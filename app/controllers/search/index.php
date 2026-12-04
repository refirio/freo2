<?php

import('app/services/entry.php');
import('app/services/category.php');

// 検索結果のページは、検索エンジンに登録させない
header('X-Robots-Tag: noindex');

// /search/<何か> のような余分なパスは受け付けない
if ($_REQUEST['_work'] !== 'index') {
    warning('ページが見つかりません。');
}

// 検索できる型
$_view['search_types'] = service_entry_search_types();

// 対象の型（検索できる型のうち、指定されたもの。指定が無ければ、検索できる型のすべて）
$types = [];
if (isset($_GET['types']) && is_array($_GET['types'])) {
    foreach ($_GET['types'] as $type) {
        if (is_string($type) && isset($_view['search_types'][$type]) && !in_array($type, $types, true)) {
            $types[] = $type;
        }
    }
}
$targets = empty($types) ? array_keys($_view['search_types']) : $types;

// カテゴリー（検索できる型のもの。コードで指定する。どれかのカテゴリーが付いたもの）
$_view['categories'] = [];
$categories = service_category_tree(model('select_categories', [
    'order_by' => 'categories.sort, categories.id',
], [
    'associate' => true,
]));
foreach ($categories as $category) {
    if (isset($_view['search_types'][$category['type_code']])) {
        $_view['categories'][$category['type_code']][] = $category;
    }
}

$category_codes = [];
$category_ids   = [];
if (isset($_GET['categories']) && is_array($_GET['categories'])) {
    $category_ids_by_code = [];
    foreach ($_view['categories'] as $type_categories) {
        $category_ids_by_code += array_column($type_categories, 'id', 'code');
    }
    foreach ($_GET['categories'] as $category_code) {
        if (!is_string($category_code) || in_array($category_code, $category_codes, true)) {
            continue;
        }
        $category_codes[] = $category_code;
        if (isset($category_ids_by_code[$category_code])) {
            $category_ids[] = $category_ids_by_code[$category_code];
        }
    }
}

// タグ（コードで指定する。どれかのタグが付いたもの）
$_view['tags'] = model('select_tags', [
    'order_by' => 'tags.sort, tags.id',
]);

$tag_codes = [];
$tag_ids   = [];
if (isset($_GET['tags']) && is_array($_GET['tags'])) {
    $tag_ids_by_code = array_column($_view['tags'], 'id', 'code');
    foreach ($_GET['tags'] as $tag_code) {
        if (!is_string($tag_code) || in_array($tag_code, $tag_codes, true)) {
            continue;
        }
        $tag_codes[] = $tag_code;
        if (isset($tag_ids_by_code[$tag_code])) {
            $tag_ids[] = $tag_ids_by_code[$tag_code];
        }
    }
}

// 検索したか（フォームは必ず keyword を送る。記事のカテゴリー・タグのリンクは categories・tags だけを送る。キーワードが空でも、ほかの条件で新しい順に出す）
$_view['searched'] = isset($_GET['keyword']) || !empty($category_codes) || !empty($tag_codes);

// 絞り込み条件を初期化（フォームに出すため、文字列でない値は空にする）
foreach (['keyword', 'datetime_begin', 'datetime_end'] as $key) {
    if (!isset($_GET[$key]) || !is_string($_GET[$key])) {
        $_GET[$key] = '';
    }
}
$_GET['types']      = $types;
$_GET['categories'] = $category_codes;
$_GET['tags']       = $tag_codes;

// ページを取得
if (isset($_GET['page']) && is_string($_GET['page'])) {
    $_GET['page'] = max(1, intval($_GET['page']));
} else {
    $_GET['page'] = 1;
}

$_view['entries']      = [];
$_view['entry_count']  = 0;
$_view['entry_page']   = 0;
$_view['search_pager'] = null;

if ($_view['searched']) {
    // 絞り込み条件を作成（公開側なので、パスワード認証の記事は認証済みのものだけ本文を照合する）
    // 指定したカテゴリー・タグが1つも無ければ、何も見つからないようにする（条件を外すと、すべてが見つかるため）
    $filters = model('filter_entries', [
        'keyword'        => $_GET['keyword'],
        'datetime_begin' => $_GET['datetime_begin'],
        'datetime_end'   => $_GET['datetime_end'],
        'category_sets'  => empty($category_codes) ? [] : (empty($category_ids) ? [0] : $category_ids),
        'tag_sets'       => empty($tag_codes) ? [] : (empty($tag_ids) ? [0] : $tag_ids),
    ], [
        'associate' => true,
        'published' => true,
    ]);

    // エントリーを取得（型をまたいで、日時の新しい順）
    $limit = max(1, intval($GLOBALS['setting']['number_limit_search']));

    $_view['entries'] = service_entry_select_published($targets, [
        'where'    => $filters['where'],
        'order_by' => 'entries.datetime DESC, entries.id DESC',
        'limit'    => [
            ':offset, :limit',
            [
                'offset' => $limit * ($_GET['page'] - 1),
                'limit'  => $limit,
            ],
        ],
    ]);
    foreach ($_view['entries'] as $index => $entry) {
        $_view['entries'][$index]['url']       = service_entry_url($entry);
        $_view['entries'][$index]['type_name'] = $_view['search_types'][$entry['type_code']]['name'];
    }

    $entry_count = service_entry_select_published($targets, [
        'select' => 'COUNT(*) AS count',
        'where'  => $filters['where'],
    ]);
    $_view['entry_count'] = $entry_count[0]['count'];
    $_view['entry_page']  = ceil($entry_count[0]['count'] / $limit);

    // ページ送りのURLを作成（キーワードは空でも付けて、検索した状態を引き継ぐ。ビューで page=<ページ> を付ける）
    $pagers = ['keyword=' . rawurlencode($_GET['keyword'])];
    foreach (['datetime_begin', 'datetime_end'] as $key) {
        if ($_GET[$key] !== '') {
            $pagers[] = $key . '=' . rawurlencode($_GET[$key]);
        }
    }
    foreach ($types as $type) {
        $pagers[] = 'types[]=' . rawurlencode($type);
    }
    foreach ($category_codes as $category_code) {
        $pagers[] = 'categories[]=' . rawurlencode($category_code);
    }
    foreach ($tag_codes as $tag_code) {
        $pagers[] = 'tags[]=' . rawurlencode($tag_code);
    }
    $_view['search_pager'] = '/search?' . implode('&', $pagers) . '&page=';
}

// タイトル
$_view['title'] = $GLOBALS['string']['heading_search'];
