<?php

// 対象を検証
if (!preg_match('/^[\w\-]+$/', $_GET['target'])) {
    error('不正なアクセスです。', ['token' => token('create')]);
}
if (!preg_match('/^[\w\-]+$/', $_GET['key'])) {
    error('不正なアクセスです。', ['token' => token('create')]);
}

// 形式を検証
if (!preg_match('/^[\w\-]+$/', $_GET['format']) || empty($GLOBALS['config']['file_permission'][$_GET['format']])) {
    error('不正なアクセスです。', ['token' => token('create')]);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // ワンタイムトークン
    if (!token('check')) {
        error('不正なアクセスです。', ['token' => token('create')]);
    }

    // 入力データを検証＆登録
    $files = [];
    if (!isset($_FILES[$_GET['key']]['tmp_name'])) {
        error('ファイルが送信されていません。', ['token' => token('create')]);
    } elseif (is_array($_FILES[$_GET['key']]['tmp_name'])) {
        // ファイル一括アップロード
        $key = 0;
        if (isset($_SESSION['file'][$_GET['target']][$_GET['key']])) {
            $key = count($_SESSION['file'][$_GET['target']][$_GET['key']]);
        }

        foreach ($_FILES[$_GET['key']]['tmp_name'] as $index => $tmp_name) {
            if (is_uploaded_file($tmp_name)) {
                $names = [];
                $ext   = null;
                foreach (array_keys($GLOBALS['config']['file_permission'][$_GET['format']]) as $permission) {
                    $names[] = $GLOBALS['config']['file_permission'][$_GET['format']][$permission]['name'];

                    if (preg_match($GLOBALS['config']['file_permission'][$_GET['format']][$permission]['regexp'], $_FILES[$_GET['key']]['name'][$index])) {
                        $ext = $GLOBALS['config']['file_permission'][$_GET['format']][$permission]['ext'];

                        break;
                    }
                }
                if ($ext === null) {
                    error('アップロードできるファイル形式は' . implode('、', $names) . 'のみです。', ['token' => token('create')]);
                }

                // 内容は一時ファイルに保存し、セッションには名前と場所だけを入れる（セッションに入れると、大きなファイルで画面が開けなくなるため）
                $file = service_entry_file_upload($_FILES[$_GET['key']]['name'][$index], $tmp_name, $_GET['format'] === 'image');
                if ($file === false) {
                    error('ファイルを保存できません。', ['token' => token('create')]);
                }

                $_SESSION['file'][$_GET['target']][$_GET['key']][$index + $key] = $file;

                $files[] = [
                    'name'     => $_FILES[$_GET['key']]['name'][$index],
                    'filename' => service_entry_file_name($_FILES[$_GET['key']]['name'][$index]),
                    'data'     => MAIN_FILE . '/admin/file?_type=image&target=' . $_GET['target'] . '&key=' . $_GET['key'] . '&index=' . ($index + $key) . '&format=' . $_GET['format'] . '&size=thumbnail',
                ];
            }
        }
    } else {
        // ファイルアップロード
        if (is_uploaded_file($_FILES[$_GET['key']]['tmp_name'])) {
            $names = [];
            $ext   = null;
            foreach (array_keys($GLOBALS['config']['file_permission'][$_GET['format']]) as $permission) {
                $names[] = $GLOBALS['config']['file_permission'][$_GET['format']][$permission]['name'];

                if (preg_match($GLOBALS['config']['file_permission'][$_GET['format']][$permission]['regexp'], $_FILES[$_GET['key']]['name'])) {
                    $ext = $GLOBALS['config']['file_permission'][$_GET['format']][$permission]['ext'];

                    break;
                }
            }
            if ($ext === null) {
                error('アップロードできるファイル形式は' . implode('、', $names) . 'のみです。', ['token' => token('create')]);
            }

            // 内容は一時ファイルに保存し、セッションには名前と場所だけを入れる（差し替える前の一時ファイルは削除する）
            $file = service_entry_file_upload($_FILES[$_GET['key']]['name'], $_FILES[$_GET['key']]['tmp_name'], $_GET['format'] === 'image');
            if ($file === false) {
                error('ファイルを保存できません。', ['token' => token('create')]);
            }

            if (isset($_SESSION['file'][$_GET['target']][$_GET['key']]['temp']) && service_storage_exist($_SESSION['file'][$_GET['target']][$_GET['key']]['temp'])) {
                service_storage_remove($_SESSION['file'][$_GET['target']][$_GET['key']]['temp']);
            }

            if (isset($_SESSION['file'][$_GET['target']][$_GET['key']]['temp_thumbnail']) && service_storage_exist($_SESSION['file'][$_GET['target']][$_GET['key']]['temp_thumbnail'])) {
                service_storage_remove($_SESSION['file'][$_GET['target']][$_GET['key']]['temp_thumbnail']);
            }

            $_SESSION['file'][$_GET['target']][$_GET['key']] = $file;

            $files[] = [
                'name' => $_FILES[$_GET['key']]['name'],
                'data' => MAIN_FILE . '/admin/file?_type=image&target=' . $_GET['target'] . '&key=' . $_GET['key'] . '&format=' . $_GET['format'] . '&size=thumbnail',
            ];
        }
    }

    ok(null, ['files' => $files, 'token' => token('create')]);
} else {
    error('不正なアクセスです。', ['token' => token('create')]);
}
