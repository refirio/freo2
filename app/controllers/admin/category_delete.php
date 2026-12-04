<?php

import('app/services/category.php');

// ワンタイムトークン
if (!token('check')) {
    error('不正な操作が検出されました。送信内容を確認して再度実行してください。');
}

// アクセス元
if (empty($_SERVER['HTTP_REFERER']) || !preg_match('/^' . preg_quote($GLOBALS['config']['http_url'], '/') . '/', $_SERVER['HTTP_REFERER'])) {
    error('不正なアクセスです。');
}

if (!empty($_POST['id'])) {
    // 削除するカテゴリーのコードと型を取得
    $categories = model('select_categories', [
        'select' => 'code, type_id',
        'where'  => [
            'id = :id',
            [
                'id' => $_POST['id'],
            ],
        ],
    ]);

    // トランザクションを開始
    db_transaction();

    // カテゴリーを削除
    $resource = service_category_delete([
        'where' => [
            'categories.id = :id',
            [
                'id' => $_POST['id'],
            ],
        ],
    ], [
        'category' => true,
    ]);
    if (!$resource) {
        error('データを削除できません。');
    }

    // トランザクションを終了
    db_commit();

    // 親カテゴリーを取得
    $parent = empty($categories) ? null : service_category_parent($categories[0]['code'], $categories[0]['type_id']);

    // リダイレクト
    redirect(service_category_list('ok=delete', $parent));
} else {
    // リダイレクト
    redirect('/admin/category?warning=delete');
}
