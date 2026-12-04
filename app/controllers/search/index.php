<?php

import('app/services/entry.php');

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

// 検索したか（フォームは必ず keyword を送る。キーワードが空でも、ほかの条件で新しい順に出す）
$_view['searched'] = isset($_GET['keyword']);

// 絞り込み条件を初期化（フォームに出すため、文字列でない値は空にする）
foreach (['keyword', 'datetime_begin', 'datetime_end'] as $key) {
    if (!isset($_GET[$key]) || !is_string($_GET[$key])) {
        $_GET[$key] = '';
    }
}
$_GET['types'] = $types;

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
    $filters = model('filter_entries', [
        'keyword'        => $_GET['keyword'],
        'datetime_begin' => $_GET['datetime_begin'],
        'datetime_end'   => $_GET['datetime_end'],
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
        'select' => 'COUNT(DISTINCT entries.id) AS count',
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
    $_view['search_pager'] = '/search?' . implode('&', $pagers) . '&page=';
}

// タイトル
$_view['title'] = $GLOBALS['string']['heading_search'];
