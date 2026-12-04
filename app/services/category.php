<?php

import('app/services/log.php');
import('app/services/entry.php');

/**
 * カテゴリーを階層の順に並べる
 *
 * コードの / で親を判定し（同じ型の、存在する最も近い祖先。service_entry_parent() と同じ）、親の直後に子を並べる。兄弟は渡した順のまま（sort, id の順で渡す）。各行に parent（親のコード。無ければ null）と depth（階層の深さ。0 から）を足す
 *
 * @param array $categories select_categories() で取得したカテゴリー
 *
 * @return array
 */
function service_category_tree($categories)
{
    // 型ごとのコード
    $codes = [];
    foreach ($categories as $category) {
        $codes[$category['type_id']][] = $category['code'];
    }

    // 親を判定
    $roots    = [];
    $children = [];
    foreach ($categories as $index => $category) {
        $parent = service_entry_parent($category['code'], $codes[$category['type_id']]);

        $categories[$index]['parent'] = $parent;
        if ($parent === null) {
            $roots[] = $index;
        } else {
            $children[$category['type_id']][$parent][] = $index;
        }
    }

    // 親の直後に子を並べる
    $results = [];
    $stack   = [];
    foreach (array_reverse($roots) as $index) {
        $stack[] = [$index, 0];
    }
    while (!empty($stack)) {
        list($index, $depth) = array_pop($stack);

        $category          = $categories[$index];
        $category['depth'] = $depth;
        $results[]         = $category;

        if (isset($children[$category['type_id']][$category['code']])) {
            foreach (array_reverse($children[$category['type_id']][$category['code']]) as $child) {
                $stack[] = [$child, $depth + 1];
            }
        }
    }

    return $results;
}

/**
 * 親カテゴリーのコードを取得
 *
 * 同じ型のカテゴリーのうち、存在する最も近い祖先を親とする
 *
 * @param string $code
 * @param int    $type_id
 *
 * @return string|null
 */
function service_category_parent($code, $type_id)
{
    if (!is_string($code) || $code === '' || empty($type_id)) {
        return null;
    }

    $categories = model('select_categories', [
        'select' => 'code',
        'where'  => [
            'type_id = :type_id',
            [
                'type_id' => $type_id,
            ],
        ],
    ]);

    return service_entry_parent($code, array_column($categories, 'code'));
}

/**
 * 親カテゴリーを階層順に取得
 *
 * $parent と、その祖先のカテゴリーを一覧のトップに近い順に返す（パンくずに使う）
 *
 * @param string|null $parent
 *
 * @return array
 */
function service_category_parents($parent)
{
    $parents = [];
    if ($parent === null) {
        return $parents;
    }

    $categories = model('select_categories', [
        'select' => 'code, name, type_id',
    ]);
    $names = array_column($categories, 'name', 'code');
    $types = array_column($categories, 'type_id', 'code');

    // 親は同じ型のカテゴリーから探す
    $codes = [];
    foreach ($categories as $category) {
        $codes[$category['type_id']][] = $category['code'];
    }

    for ($code = $parent; $code !== null; $code = service_entry_parent($code, $codes[$types[$code]])) {
        if (!isset($names[$code])) {
            break;
        }
        array_unshift($parents, [
            'code' => $code,
            'name' => $names[$code],
        ]);
    }

    return $parents;
}

/**
 * カテゴリー一覧のURLを取得
 *
 * @param string      $query
 * @param string|null $parent
 *
 * @return string
 */
function service_category_list($query, $parent)
{
    $url = '/admin/category?' . $query;
    if ($parent !== null) {
        $url .= '&parent=' . rawurlencode($parent);
    }

    return $url;
}

/**
 * カテゴリーの登録
 *
 * @param array $queries
 * @param array $options
 *
 * @return resource
 */
function service_category_insert($queries, $options = [])
{
    // 操作ログの記録
    service_log_record(null, 'categories', 'insert');

    // カテゴリーを登録
    $resource = model('insert_categories', $queries, $options);
    if (!$resource) {
        error('データを登録できません。');
    }

    return $resource;
}

/**
 * カテゴリーの編集
 *
 * @param array $queries
 * @param array $options
 *
 * @return resource
 */
function service_category_update($queries, $options = [])
{
    $options = [
        'id'     => isset($options['id'])     ? $options['id']     : null,
        'update' => isset($options['update']) ? $options['update'] : null,
    ];

    // 最終編集日時を確認
    if (isset($options['id']) && isset($options['update']) && (!isset($queries['set']['modified']) || $queries['set']['modified'] !== false)) {
        $categories = model('select_categories', [
            'where' => [
                'id = :id AND modified > :update',
                [
                    'id'     => $options['id'],
                    'update' => $options['update'],
                ],
            ],
        ]);
        if (!empty($categories)) {
            error('編集開始後にデータが更新されています。');
        }
    }

    // 操作ログの記録
    service_log_record(null, 'categories', 'update');

    // カテゴリーを編集
    $resource = model('update_categories', $queries, $options);
    if (!$resource) {
        error('データを編集できません。');
    }

    return $resource;
}

/**
 * カテゴリーの削除
 *
 * @param array $queries
 * @param array $options
 *
 * @return resource
 */
function service_category_delete($queries, $options = [])
{
    // 操作ログの記録
    service_log_record(null, 'categories', 'delete');

    // カテゴリーを削除
    $resource = model('delete_categories', $queries, $options);
    if (!$resource) {
        error('データを削除できません。');
    }

    return $resource;
}

/**
 * カテゴリーの並び順を一括変更
 *
 * @param array $data
 *
 * @return void
 */
function service_category_sort($data)
{
    // 並び順を更新
    foreach ($data as $id => $sort) {
        if (!preg_match('/^[\w\-\/]+$/', $id)) {
            continue;
        }
        if (!preg_match('/^\d+$/', $sort)) {
            continue;
        }

        $resource = service_category_update([
            'set'   => [
                'sort' => $sort,
            ],
            'where' => [
                'id = :id',
                [
                    'id' => $id,
                ],
            ],
        ]);
        if (!$resource) {
            error('データを編集できません。');
        }
    }

    return;
}
