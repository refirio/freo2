<?php

import('app/services/category.php');

// カテゴリーを取得
$categories = service_category_tree(model('select_categories', [
    'order_by' => 'categories.sort, categories.id',
], [
    'associate' => true,
]));

// 親カテゴリーを確認
$parent = (isset($_GET['parent']) && $_GET['parent'] !== '') ? $_GET['parent'] : null;
if ($parent !== null && !in_array($parent, array_column($categories, 'code'), true)) {
    error('親カテゴリーが見つかりません。');
}

// 表示する階層のカテゴリーと、子カテゴリーの数を取得
$_view['categories'] = [];
$_view['children']   = [];
foreach ($categories as $category) {
    if ($category['parent'] === $parent) {
        $_view['categories'][] = $category;
    }
    if ($category['parent'] !== null) {
        $_view['children'][$category['parent']] = isset($_view['children'][$category['parent']]) ? $_view['children'][$category['parent']] + 1 : 1;
    }
}

// パンくずに表示する親カテゴリーを取得
$_view['parent']  = $parent;
$_view['parents'] = service_category_parents($parent);

// タイトル
$_view['title'] = 'カテゴリー管理';
