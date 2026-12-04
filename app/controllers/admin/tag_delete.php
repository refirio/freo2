<?php

import('app/services/tag.php');

// ワンタイムトークン
if (!token('check')) {
    error('不正な操作が検出されました。送信内容を確認して再度実行してください。');
}

// アクセス元
if (empty($_SERVER['HTTP_REFERER']) || !preg_match('/^' . preg_quote($GLOBALS['config']['http_url'], '/') . '/', $_SERVER['HTTP_REFERER'])) {
    error('不正なアクセスです。');
}

if (!empty($_POST['id'])) {
    // トランザクションを開始
    db_transaction();

    // タグを削除（エントリーとのひも付けも消す）
    $resource = service_tag_delete([
        'where' => [
            'tags.id = :id',
            [
                'id' => $_POST['id'],
            ],
        ],
    ], [
        'tag' => true,
    ]);
    if (!$resource) {
        error('データを削除できません。');
    }

    // トランザクションを終了
    db_commit();

    // リダイレクト
    redirect('/admin/tag?ok=delete');
} else {
    // リダイレクト
    redirect('/admin/tag?warning=delete');
}
