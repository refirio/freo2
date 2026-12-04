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

// トランザクションを開始
db_transaction();

// 並び順を更新
service_tag_sort(isset($_POST['sort']) && is_array($_POST['sort']) ? $_POST['sort'] : []);

// トランザクションを終了
db_commit();

if (isset($_POST['_type']) && $_POST['_type'] == 'json') {
    ok();
} else {
    // リダイレクト
    redirect('/admin/tag?ok=sort');
}
