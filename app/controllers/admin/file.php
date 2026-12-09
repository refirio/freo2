<?php

import('app/services/storage.php');

// 表示方法を検証
if (!isset($_GET['view'])) {
    $_GET['view'] = 'default';
}

// 対象を検証
if (!preg_match('/^[\w\-]+$/', $_GET['target'])) {
    error('不正なアクセスです。');
}
if (!preg_match('/^[\w\-]+$/', $_GET['key'])) {
    error('不正なアクセスです。');
}

// 形式を検証
if (!preg_match('/^[\w\-]+$/', $_GET['format'])) {
    error('不正なアクセスです。');
}

// 入力画面の画像を並べて取得できるよう、セッションのロックを外す（この後はセッションに書き込まない）
session_write_close();

// サムネイルを表示するか（size=thumbnail のとき。サムネイルが無ければ、元のファイルを表示する。ファイル情報の取得では使わない）
$thumbnail = isset($_GET['size']) && $_GET['size'] === 'thumbnail' && !(isset($_GET['_type']) && $_GET['_type'] === 'json');

$upload  = null;
$file    = null;
$name    = null;
$mime    = null;
$source  = null;
$content = null;

if (empty($_SESSION['file'][$_GET['target']][$_GET['key']]['delete'])) {
    if (isset($_GET['index']) && empty($_GET['id']) && isset($_SESSION['file'][$_GET['target']][$_GET['key']][$_GET['index']]['name'])) {
        // セッションから一括アップロードのファイルを取得
        $upload = $_SESSION['file'][$_GET['target']][$_GET['key']][$_GET['index']];
    } elseif (isset($_SESSION['file'][$_GET['target']][$_GET['key']]['name'])) {
        // セッションからファイルを取得
        $upload = $_SESSION['file'][$_GET['target']][$_GET['key']];
    } elseif ($_GET['target'] === 'entry' && isset($_GET['id'])) {
        // 登録内容からファイルを取得
        $results = model('select_entries', [
            'where' => [
                'id = :id',
                [
                    'id' => $_GET['id'],
                ],
            ],
        ]);
        if (empty($results)) {
            warning('データが見つかりません。');
        } else {
            $result = $results[0];
        }

        if ($_GET['key'] === 'pictures' && !empty($result['pictures'])) {
            $pictures = explode("\n", $result['pictures']);
            if (isset($_GET['index']) && isset($pictures[$_GET['index']])) {
                $result[$_GET['key']] = $pictures[$_GET['index']];
            } else {
                $result[$_GET['key']] = null;
            }
        }

        if (isset($result[$_GET['key']])) {
            $name = $result[$_GET['key']];
            $file = $GLOBALS['config']['file_target'][$_GET['target']] . intval($_GET['id']) . '/' . $name;
        }
    } elseif ($_GET['target'] === 'field' && isset($_GET['id'])) {
        // 登録内容からファイルを取得
        list($target, $id, $key) = explode('_', $_GET['key']);

        $results = model('select_field_sets', [
            'where' => [
                'field_id = :field_id AND entry_id = :entry_id',
                [
                    'field_id' => $key,
                    'entry_id' => $_GET['id'],
                ],
            ],
        ]);
        if (!empty($results)) {
            $result = $results[0];

            $name = $result['text'];
            $file = $GLOBALS['config']['file_target']['field'] . $result['entry_id'] . '_' . $result['field_id'] . '/' . $name;
        }
    }
}

if ($upload !== null) {
    // アップロードしたファイル（一時ファイルから読む。以前の形でセッションに内容があれば、それを使う）
    $name = $upload['name'];

    if ($thumbnail && isset($upload['temp_thumbnail']) && service_storage_exist($upload['temp_thumbnail'])) {
        $source = $upload['temp_thumbnail'];
    } elseif (isset($upload['temp'])) {
        if (service_storage_exist($upload['temp'])) {
            $source = $upload['temp'];
        }
    } else {
        $content = service_entry_file_data($upload);
    }
} elseif ($file !== null) {
    // 登録済みのファイル
    if ($thumbnail && service_storage_exist(app_file_thumbnail($file))) {
        $source = app_file_thumbnail($file);
    } elseif (service_storage_exist($file)) {
        $source = $file;
    }
}

// ファイル名からマイムタイプを取得
if ($name !== null && ($source !== null || $content !== null) && !empty($GLOBALS['config']['file_permission'][$_GET['format']])) {
    foreach ($GLOBALS['config']['file_permission'][$_GET['format']] as $permission) {
        if (preg_match($permission['regexp'], $name)) {
            $mime = $permission['mime'];

            break;
        }
    }
}

if (isset($_GET['_type']) && $_GET['_type'] === 'json') {
    // ファイル情報を取得
    if ($source !== null) {
        $content = service_storage_get($source);
    }
    if ($content === null) {
        $width  = null;
        $height = null;
    } else {
        list($width, $height) = getimagesize('data:application/octet-stream;base64,' . base64_encode($content));
    }

    // JSON形式で出力
    header('Content-Type: application/json; charset=' . MAIN_CHARSET);

    echo json_encode([
        'status' => 'OK',
        'mime'   => $mime,
        'width'  => $width,
        'height' => $height,
    ]);
} else {
    // 表示するファイルが無ければダミーの画像、画像以外の形式なら代わりの画像を出力する
    $local = null;
    if ($source === null && $content === null) {
        $local = $GLOBALS['config']['file_dummy'][$_GET['format']];
    } elseif (!empty($GLOBALS['config']['file_alternative'][$_GET['format']])) {
        $local = $GLOBALS['config']['file_alternative'][$_GET['format']];
    }

    // ファイルを出力
    if ($local !== null) {
        header('Content-type: image/png');

        readfile($local);
    } else {
        header('Content-type: ' . ($mime === null ? 'image/png' : $mime));

        if ($content !== null) {
            echo $content;
        } elseif ($GLOBALS['config']['storage_type'] === 'file') {
            // 内容をメモリに読み込まずに流す（出力バッファがあると、すべてメモリに溜めるので外す）
            header('Content-Length: ' . filesize($source));

            while (ob_get_level() > 0) {
                ob_end_clean();
            }
            readfile($source);
        } else {
            echo service_storage_get($source);
        }
    }
}

exit;
