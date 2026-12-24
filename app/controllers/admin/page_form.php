<?php

import('app/services/entry.php');
import('app/services/category.php');
import('app/services/draft.php');
import('libs/modules/file.php');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // ワンタイムトークン
    if ((empty($_POST['view']) || $_POST['view'] !== 'preview') && !token('check')) {
        error('不正な操作が検出されました。送信内容を確認して再度実行してください。');
    }

    // アクセス元
    if (empty($_SERVER['HTTP_REFERER']) || !preg_match('/^' . preg_quote($GLOBALS['config']['http_url'], '/') . '/', $_SERVER['HTTP_REFERER'])) {
        error('不正なアクセスです。');
    }

    // 入力データを整理
    $post = [
        'entry' => model('normalize_entries', [
            'id'             => $_POST['id']             ?? '',
            'type_id'        => $_POST['type_id']        ?? '',
            'public'         => $_POST['public']         ?? '',
            'public_begin'   => $_POST['public_begin']   ?? '',
            'public_end'     => $_POST['public_end']     ?? '',
            'password'       => $_POST['password']       ?? '',
            'datetime'       => $_POST['datetime']       ?? '',
            'code'           => $_POST['code']           ?? '',
            'title'          => $_POST['title']          ?? '',
            'text'           => $_POST['text']           ?? '',
            'text_type'      => $_POST['text_type']      ?? '',
            'comment'        => $_POST['comment']        ?? '',
            'field_sets'     => $_POST['field_sets']     ?? [],
            'category_sets'  => $_POST['category_sets']  ?? [],
            'attribute_sets' => $_POST['attribute_sets'] ?? [],
            'tag_sets'       => $_POST['tag_sets']       ?? [],
            'picture_files'  => $_POST['picture_files']  ?? [],
        ]),
    ];

    if (isset($_POST['view']) && $_POST['view'] === 'preview') {
        // プレビュー
        $_view['entry'] = $post['entry'];
    } elseif (isset($_POST['view']) && ($_POST['view'] === 'draft' || $_POST['view'] === 'draft_delete')) {
        // 下書きを保存・破棄
        service_draft_post('page', $post['entry'], $_POST['view'], !empty($_POST['draft']));
    } else {
        // 入力データを検証＆登録
        $warnings = model('validate_entries', $post['entry']);
        if (isset($_POST['_type']) && $_POST['_type'] === 'json') {
            if (empty($warnings)) {
                ok();
            } else {
                warning($warnings);
            }
        } else {
            if (empty($warnings)) {
                $_SESSION['post']['entry'] = $post['entry'];
                $_SESSION['post']['draft'] = !empty($_POST['draft']);

                // フォワード
                forward('/admin/page_post');
            } else {
                $_view['entry'] = $post['entry'];

                $_view['warnings'] = $warnings;
            }
        }
    }
} else {
    // 初期データを取得
    if (empty($_GET['id'])) {
        $_view['entry'] = model('default_entries');

        $_view['entry']['code']      = $GLOBALS['setting']['page_default_code'] ? localdate($GLOBALS['setting']['page_default_code']) : '';
        $_view['entry']['text_type'] = $GLOBALS['setting']['page_text_type'];

        // 子ページの一覧から登録する場合、コードの先頭に親ページのコードを入れる
        if (isset($_GET['parent']) && $_GET['parent'] !== '') {
            if (!in_array($_GET['parent'], service_entry_page_codes(), true)) {
                error('親ページが見つかりません。');
            }

            $_view['entry']['code'] = $_GET['parent'] . '/' . $_view['entry']['code'];
        }
    } else {
        $entries = model('select_entries', [
            'where' => [
                'entries.id = :id AND types.code = ' . db_escape('page'),
                [
                    'id' => $_GET['id'],
                ],
            ],
        ], [
            'associate' => true,
        ]);
        if (empty($entries)) {
            warning('編集データが見つかりません。');
        } else {
            $_view['entry'] = $entries[0];

            // 下書きを読み込む
            if (isset($_GET['draft'])) {
                $draft = service_draft_select($_view['entry']['id']);
                if ($draft !== null) {
                    $_view['entry'] = service_draft_merge($_view['entry'], $draft['data']);
                }
            }
        }
    }

    if (isset($_GET['_type']) && $_GET['_type'] === 'json') {
        // アップロードファイルを確認
        $files = [
            'pictures'  => $_view['entry']['pictures']  ? file_mimetype($_view['entry']['pictures'])  : null,
            'thumbnail' => $_view['entry']['thumbnail'] ? file_mimetype($_view['entry']['thumbnail']) : null,
        ];
        if (!empty($_GET['id'])) {
            $field_sets = model('select_field_sets', [
                'select' => 'field_sets.field_id, field_sets.text',
                'where'  => [
                    'field_sets.entry_id = :entry_id AND (fields.kind = ' . db_escape('image') . ' OR fields.kind = ' . db_escape('file') . ')',
                    [
                        'entry_id' => $_GET['id'],
                    ],
                ],
            ], [
                'associate' => true,
            ]);
            foreach ($field_sets as $field_set) {
                $key = 'field_' . $_GET['id'] . '_' . $field_set['field_id'];

                if ($field_set['text']) {
                    $files[$key] = file_mimetype($field_set['text']);
                }
            }
        }

        // JSON形式で出力
        header('Content-Type: application/json; charset=' . MAIN_CHARSET);

        echo json_encode([
            'status' => 'OK',
            'data'   => $_view,
            'files'  => $files,
        ]);

        exit;
    } else {
        // 投稿セッションを初期化
        unset($_SESSION['post']);

        // 投稿ファイルを破棄
        service_entry_file_clear();
    }

    // 編集開始日時を記録
    if (!empty($_GET['id'])) {
        $_SESSION['update']['entry'] = localdate('Y-m-d H:i:s');
    }
}

if ((empty($_POST['view']) || $_POST['view'] !== 'preview')) {
    // エントリーの表示用データ作成
    $_view['entry'] = model('view_entries', $_view['entry'] ?? []);
}

// パンくずに表示する親ページを取得（入力中のコードから判定する）
$_view['parents'] = service_entry_page_parents(service_entry_parent($_view['entry']['code'], service_entry_page_codes()));

// 型を取得
$types = model('select_types', [
    'where' => 'code = ' . db_escape('page'),
]);
$_view['type'] = $types[0];

// フィールドを取得
$_view['fields'] = model('select_fields', [
    'where'    => 'type_id = ' . intval($_view['type']['id']),
    'order_by' => 'sort, id',
]);

// カテゴリーを取得
$_view['categories'] = service_category_tree(model('select_categories', [
    'where'    => 'type_id = ' . intval($_view['type']['id']),
    'order_by' => 'sort, id',
]));

// 属性を取得
$_view['attributes'] = model('select_attributes', [
    'order_by' => 'sort, id',
]);

// タグを取得（選んでいるタグは、保存済みのデータでも送信した値でも同じ形にする）
$_view['tags']    = model('select_tags', [
    'order_by' => 'tags.sort, tags.id',
]);
$_view['tag_ids'] = service_entry_set_ids($_view['entry']['tag_sets'] ?? [], 'tag_id');

// 下書きを取得
$_view['draft'] = service_draft_form($_view['entry'], isset($_GET['draft']) || !empty($_POST['draft']));

if (isset($_POST['view']) && $_POST['view'] === 'preview') {
    // 確認画面に表示する内容を作成
    $_view['preview'] = service_entry_preview($_view['entry'], $_view['type'], $_view['fields'], $_view['categories'], $_view['attributes'], $_view['tags']);
    $_view['entry']   = model('view_entries', $_view['entry']);
}

// タイトル
if (empty($_GET['id'])) {
    $_view['title'] = 'ページ登録';
} else {
    $_view['title'] = 'ページ編集';
}
