<?php

import('app/services/storage.php');
import('app/services/media.php');

// 対象のディレクトリを確認
$directory = $_SERVER['REQUEST_METHOD'] === 'POST' ? ($_POST['directory'] ?? '') : ($_GET['directory'] ?? '');
if (!service_media_directory_valid($directory)) {
    error('ディレクトリの指定が不正です。');
}
if ($GLOBALS['authority']['power'] < 3 && !preg_match('/^' . preg_quote($GLOBALS['config']['media_author_dir'], '/') . '(\/|$)/', $directory)) {
    // 投稿者は、投稿者用のディレクトリの中だけ更新できる
    error('ディレクトリの指定が不正です。');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // ワンタイムトークン
    if (!token('check')) {
        error('不正な操作が検出されました。送信内容を確認して再度実行してください。');
    }

    // アクセス元
    if (empty($_SERVER['HTTP_REFERER']) || !preg_match('/^' . preg_quote($GLOBALS['config']['http_url'], '/') . '/', $_SERVER['HTTP_REFERER'])) {
        error('不正なアクセスです。');
    }

    if (isset($_POST['exec']) && $_POST['exec'] === 'start') {
        // 画像を扱えないと、作り直せずに今あるサムネイルを消すだけになるので、始めない
        if (!service_media_thumbnail_available()) {
            error('サーバーの画像処理（GD）が使えないため、サムネイルを作成できません。');
        }

        // 作成・削除するサムネイルを調べる
        $_SESSION['media_thumbnail'] = [
            'items'    => service_media_thumbnail_check($directory, !empty($_POST['all'])),
            'created'  => 0,
            'removed'  => 0,
            'failures' => [],
        ];

        ok(null, [
            'token' => token('create'),
            'total' => count($_SESSION['media_thumbnail']['items']),
        ]);
    }

    if (isset($_POST['exec']) && $_POST['exec'] === 'step') {
        if (!isset($_SESSION['media_thumbnail'])) {
            error('サムネイルの更新を開始していません。');
        }

        // 画像の大きさで掛かる時間が違うので、件数ではなく時間で区切る（1件は必ず進める）
        $items  = $_SESSION['media_thumbnail']['items'];
        $offset = isset($_POST['offset']) ? max(0, intval($_POST['offset'])) : 0;
        $start  = microtime(true);

        while ($offset < count($items)) {
            $item = $items[$offset++];

            if (!service_media_thumbnail_update($item)) {
                // FTPで置いたファイルの名前はUTF-8とは限らないので、JSONにできる文字列にする
                $_SESSION['media_thumbnail']['failures'][] = mb_scrub($item['path'], 'UTF-8');
            } elseif ($item['exec'] === 'create') {
                $_SESSION['media_thumbnail']['created']++;
            } else {
                $_SESSION['media_thumbnail']['removed']++;
            }

            if (microtime(true) - $start >= 2) {
                break;
            }
        }

        $values = [
            'token'    => token('create'),
            'done'     => $offset,
            'total'    => count($items),
            'created'  => $_SESSION['media_thumbnail']['created'],
            'removed'  => $_SESSION['media_thumbnail']['removed'],
            'failures' => $_SESSION['media_thumbnail']['failures'],
        ];

        if ($offset >= count($items)) {
            unset($_SESSION['media_thumbnail']);
        }

        ok(null, $values);
    }

    error('不正なアクセスです。');
}

$_view['directory'] = $directory;

// タイトル
$_view['title'] = 'サムネイル更新';
