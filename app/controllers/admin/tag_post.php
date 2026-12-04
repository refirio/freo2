<?php

import('app/services/tag.php');

// フォワードを確認
if (forward() === null) {
    error('不正なアクセスです。');
}

// 投稿データを確認
if (empty($_SESSION['post'])) {
    // リダイレクト
    redirect('/admin/tag_form');
}

// トランザクションを開始
db_transaction();

if (empty($_SESSION['post']['tag']['id'])) {
    // タグを登録
    $resource = service_tag_insert([
        'values' => [
            'code' => $_SESSION['post']['tag']['code'],
            'name' => $_SESSION['post']['tag']['name'],
            'memo' => $_SESSION['post']['tag']['memo'],
            'sort' => $_SESSION['post']['tag']['sort'],
        ],
    ]);
    if (!$resource) {
        error('データを登録できません。');
    }
} else {
    // タグを編集
    $resource = service_tag_update([
        'set'   => [
            'code' => $_SESSION['post']['tag']['code'],
            'name' => $_SESSION['post']['tag']['name'],
            'memo' => $_SESSION['post']['tag']['memo'],
        ],
        'where' => [
            'id = :id',
            [
                'id' => $_SESSION['post']['tag']['id'],
            ],
        ],
    ], [
        'id'     => intval($_SESSION['post']['tag']['id']),
        'update' => $_SESSION['update']['tag'],
    ]);
    if (!$resource) {
        error('データを編集できません。');
    }
}

// トランザクションを終了
db_commit();

// 投稿セッションを初期化
unset($_SESSION['post']);
unset($_SESSION['update']);

// リダイレクト
redirect('/admin/tag?ok=post');
