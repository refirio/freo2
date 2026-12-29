<?php

import('app/services/plugin.php');

// ワンタイムトークン
if (!token('check')) {
    error('不正な操作が検出されました。送信内容を確認して再度実行してください。');
}

// アクセス元
if (empty($_SERVER['HTTP_REFERER']) || !preg_match('/^' . preg_quote($GLOBALS['config']['http_url'], '/') . '/', $_SERVER['HTTP_REFERER'])) {
    error('不正なアクセスです。');
}

// 権限
if ($GLOBALS['authority']['power'] < 3) {
    error('不正なアクセスです。');
}

// 対象を確認（ファイルのパスに使うので、ディレクトリの区切りや相対指定を受け付けない）
if (!isset($_POST['code']) || !preg_match('/^[\w\-]+$/', $_POST['code'])) {
    error('不正なアクセスです。');
}

// プラグインを取得
import(MAIN_PATH . $GLOBALS['config']['plugin_path'] . $_POST['code'] . '/' . 'config.php');

// セットアップ用ディレクトリ
$setup_dir = MAIN_PATH . $GLOBALS['config']['plugin_path'] . $_POST['code'] . '/setup/';

// アップグレード用ファイルがあれば取得
$upgrades = [];
if (is_dir($setup_dir) && ($dh = opendir($setup_dir))) {
    while (($entry = readdir($dh)) !== false) {
        if (preg_match('/^upgrade_(.*)_(.*)_(.*)\.php$/', $entry, $matches)) {
            $upgrades[$matches[1] . '.' . $matches[2] . '.' . $matches[3]] = $entry;
        }
    }
    closedir($dh);

    // バージョンの古い順に実行する（ディレクトリから読み込む順番は決まっていないため）
    uksort($upgrades, 'version_compare');
}

// トランザクションを開始
//db_transaction();

if ($_POST['exec'] == 'install') {
    // プラグインをインストール
    if (file_exists($setup_dir . 'install.php')) {
        import($setup_dir . 'install.php');
    }

    if (!empty($upgrades)) {
        foreach ($upgrades as $version => $entry) {
            if (version_compare($GLOBALS['plugin'][$_POST['code']]['version'], $version, '>=')) {
                import($setup_dir . $entry);
            }
        }
    }

    $resource = service_plugin_insert([
        'values' => [
            'code'    => $GLOBALS['plugin'][$_POST['code']]['code'],
            'version' => $GLOBALS['plugin'][$_POST['code']]['version'],
            'enabled' => 0,
            'setting' => isset($GLOBALS['plugin'][$_POST['code']]['setting_default']) ? json_encode($GLOBALS['plugin'][$_POST['code']]['setting_default']) : null,
        ],
    ]);
    if (!$resource) {
        error('プラグインをインストールできません。');
    }
} elseif ($_POST['exec'] == 'uninstall') {
    // プラグインをアンインストール
    if (file_exists($setup_dir . 'uninstall.php')) {
        import($setup_dir . 'uninstall.php');
    }

    $resource = service_plugin_delete([
        'where' => [
            'code = :code',
            [
                'code' => $_POST['code'],
            ],
        ],
    ]);
    if (!$resource) {
        error('プラグインをアンインストールできません。');
    }
} elseif ($_POST['exec'] == 'upgrade') {
    // プラグインをアップグレード
    $plugins = model('select_plugins', [
        'where' => [
            'code = :code',
            [
                'code' => $_POST['code'],
            ],
        ],
    ]);
    if (empty($plugins)) {
        error('プラグイン情報を取得できません。');
    }

    if (!empty($upgrades)) {
        foreach ($upgrades as $version => $entry) {
            if (version_compare($GLOBALS['plugin'][$_POST['code']]['version'], $version, '>=') && version_compare($plugins[0]['version'], $version, '<')) {
                import($setup_dir . $entry);
            }
        }
    }

    $setting = $plugins[0]['setting'] ? json_decode($plugins[0]['setting'], true) : [];

    if (isset($GLOBALS['plugin'][$_POST['code']]['setting_default'])) {
        foreach ($GLOBALS['plugin'][$_POST['code']]['setting_default'] as $key => $value) {
            if (!isset($setting[$key])) {
                $setting[$key] = $value;
            }
        }
    }

    $resource = service_plugin_update([
        'set'   => [
            'version' => $GLOBALS['plugin'][$_POST['code']]['version'],
            'setting' => $setting ? json_encode($setting) : null,
        ],
        'where' => [
            'code = :code',
            [
                'code' => $_POST['code'],
            ],
        ],
    ]);
    if (!$resource) {
        error('プラグインのバージョンを更新できません。');
    }
} elseif ($_POST['exec'] == 'setting') {
    // プラグイン設定を更新
    $setting = [];
    foreach ($GLOBALS['plugin'][$_POST['code']]['setting_define'] as $key => $value) {
        if (isset($_POST['setting'][$key])) {
            if ($value['required'] && $_POST['setting'][$key] === '') {
                error($value['name'] . 'が入力されていません。');
            } elseif ($value['type'] == 'number' && !is_numeric($_POST['setting'][$key])) {
                error($value['name'] . 'は半角数字で入力してください。');
            }
        }
        $setting[$key] = $_POST['setting'][$key] ?? 0;
    }

    $resource = service_plugin_update([
        'set'   => [
            'setting' => json_encode($setting),
        ],
        'where' => [
            'code = :code',
            [
                'code' => $_POST['code'],
            ],
        ],
    ]);
    if (!$resource) {
        error('プラグイン設定を更新できません。');
    }
} elseif ($_POST['exec'] == 'enable') {
    // プラグインを有効化
    $resource = service_plugin_update([
        'set'   => [
            'enabled' => 1,
        ],
        'where' => [
            'code = :code',
            [
                'code' => $_POST['code'],
            ],
        ],
    ]);
    if (!$resource) {
        error('プラグインを有効化できません。');
    }
} elseif ($_POST['exec'] == 'disable') {
    // プラグインを無効化
    $resource = service_plugin_update([
        'set'   => [
            'enabled' => 0,
        ],
        'where' => [
            'code = :code',
            [
                'code' => $_POST['code'],
            ],
        ],
    ]);
    if (!$resource) {
        error('プラグインを無効化できません。');
    }
} else {
    error('不正なアクセスです。');
}

// トランザクションを終了
//db_commit();

// リダイレクト
redirect('/admin/plugin?ok=' . $_POST['exec']);
