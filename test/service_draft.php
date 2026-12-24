<?php

// 設定ファイルを読み込み
import('app/config.php');

// コードカバレッジの記録を開始
if (!isset($_GET['_test'])) {
    service('coverage.php');
    service_coverage_start();
}

// ライブラリを読み込み
model('drafts.php');
model('entries.php');
model('fields.php');
model('field_sets.php');
model('categories.php');
model('category_sets.php');
model('attribute_sets.php');
model('tags.php');
model('tag_sets.php');
model('types.php');
model('logs.php');
service('draft.php');

// リクエスト情報を用意
$_SERVER['REMOTE_ADDR']     = '127.0.0.1';
$_SERVER['HTTP_USER_AGENT'] = 'freo/2';

// 既存データ削除
db_query('TRUNCATE TABLE ' . DATABASE_PREFIX . 'drafts;');
db_query('TRUNCATE TABLE ' . DATABASE_PREFIX . 'entries;');
db_query('TRUNCATE TABLE ' . DATABASE_PREFIX . 'fields;');
db_query('TRUNCATE TABLE ' . DATABASE_PREFIX . 'field_sets;');
db_query('TRUNCATE TABLE ' . DATABASE_PREFIX . 'categories;');
db_query('TRUNCATE TABLE ' . DATABASE_PREFIX . 'category_sets;');
db_query('TRUNCATE TABLE ' . DATABASE_PREFIX . 'attribute_sets;');
db_query('TRUNCATE TABLE ' . DATABASE_PREFIX . 'tags;');
db_query('TRUNCATE TABLE ' . DATABASE_PREFIX . 'tag_sets;');
db_query('TRUNCATE TABLE ' . DATABASE_PREFIX . 'logs;');

// トランザクションを開始
db_transaction();

// 前提データ（エントリーの型のフィールド2つ（一行入力・画像）、カテゴリー3つ（2つはエントリー、1つはページ）、タグ2つ）
$now = localdate('Y-m-d H:i:s');
foreach ([['一行入力', 'text'], ['画像', 'image']] as $index => $field) {
    db_insert([
        'insert_into' => DATABASE_PREFIX . 'fields',
        'values'      => [
            'created'  => $now,
            'modified' => $now,
            'type_id'  => 1,
            'name'     => $field[0],
            'kind'     => $field[1],
            'sort'     => $index + 1,
        ],
    ]);
}
foreach ([[1, 'news', 'ニュース'], [1, 'blog', 'ブログ'], [2, 'about', 'ページの分類']] as $index => $category) {
    db_insert([
        'insert_into' => DATABASE_PREFIX . 'categories',
        'values'      => [
            'created'  => $now,
            'modified' => $now,
            'type_id'  => $category[0],
            'code'     => $category[1],
            'name'     => $category[2],
            'sort'     => $index + 1,
        ],
    ]);
}
foreach ([['php', 'PHP'], ['js', 'JavaScript']] as $index => $tag) {
    db_insert([
        'insert_into' => DATABASE_PREFIX . 'tags',
        'values'      => [
            'created'  => $now,
            'modified' => $now,
            'code'     => $tag[0],
            'name'     => $tag[1],
            'sort'     => $index + 1,
        ],
    ]);
}

// エントリー（非公開。フィールドの一行入力と画像、カテゴリー news、タグ php）
model('insert_entries', [
    'values' => [
        'type_id'   => 1,
        'approved'  => 1,
        'public'    => 'none',
        'password'  => '',
        'datetime'  => '2026-12-01 10:00:00',
        'code'      => 'draft-entry',
        'title'     => '公開中のタイトル',
        'text'      => '公開中の本文',
        'text_type' => 'textarea',
        'comment'   => 'opened',
    ],
], [
    'field_sets'    => [1 => '公開中の値'],
    'category_sets' => [1],
    'tag_sets'      => [1],
]);
db_insert([
    'insert_into' => DATABASE_PREFIX . 'field_sets',
    'values'      => [
        'field_id' => 2,
        'entry_id' => 1,
        'text'     => 'photo.jpg',
    ],
]);
$entry_modified = model('select_entries', [
    'select' => 'modified',
    'where'  => 'id = 1',
])[0]['modified'];

// 入力画面から送られた内容（normalize_entries() で整理したもの）
$data_entry = model('normalize_entries', [
    'id'             => '1',
    'type_id'        => '1',
    'public'         => 'all',
    'public_begin'   => '',
    'public_end'     => '',
    'password'       => 'secret',
    'datetime'       => '2026-12-02 11:00',
    'code'           => 'draft-entry',
    'title'          => '下書きのタイトル',
    'text'           => "下書きの本文\n2行目",
    'text_type'      => 'textarea',
    'comment'        => 'closed',
    'field_sets'     => ['1' => '下書きの値', '2' => 'other.jpg'],
    'category_sets'  => ['2', '3'],
    'attribute_sets' => ['1'],
    'tag_sets'       => ['2', '2', 'x'],
    'picture_files'  => ['a.jpg'],
]);

// 下書きにする項目テスト（公開範囲・パスワード・属性・画像は含めない）
{
    // 確認
    $data = service_draft_data($data_entry);

    // 結果
    test_equals('draft data keys', array_keys($data), service_draft_keys());
    test_array_not_haskey('draft data public', $data, 'public');
    test_array_not_haskey('draft data password', $data, 'password');
    test_array_not_haskey('draft data attribute_sets', $data, 'attribute_sets');
    test_array_not_haskey('draft data picture_files', $data, 'picture_files');
    test_equals('draft data title', $data['title'], '下書きのタイトル');
    test_equals('draft data datetime', $data['datetime'], '2026-12-02 11:00:00');
    test_equals('draft data field_sets', $data['field_sets'], ['1' => '下書きの値']);
    test_equals('draft data category_sets', $data['category_sets'], ['2', '3']);
    test_equals('draft data tag_sets', $data['tag_sets'], ['2', '2', 'x']);
}

// 保存（新規）テスト
{
    // 保存
    service_draft_save($data_entry, $entry_modified);

    // 結果
    $draft = service_draft_select(1);
    test_not_equals('save draft', $draft, null);
    test_equals('save draft title', $draft['data']['title'], '下書きのタイトル');
    test_equals('save draft base', $draft['base'], $entry_modified);
    test_equals('save draft url', $draft['url'], '/entry/detail/draft-entry');
    test_equals('save draft changed', $draft['changed'], false);

    // 結果（エントリーは変わらないこと）
    $entries = model('select_entries', [
        'where' => 'id = 1',
    ]);
    test_equals('save draft entry title', $entries[0]['title'], '公開中のタイトル');
    test_equals('save draft entry modified', $entries[0]['modified'], $entry_modified);

    // 結果（操作ログが記録されること）
    $logs = model('select_logs', [
        'where' => 'model = ' . db_escape('drafts'),
    ]);
    test_equals('save draft log', array_column($logs, 'exec'), ['insert']);
}

// 保存（置き換え）テスト
{
    // データ
    $test_entry = $data_entry;
    $test_entry['title'] = '直した下書き';

    // 保存
    service_draft_save($test_entry, $entry_modified);

    // 結果（1件のまま置き換わること）
    $drafts = model('select_drafts', [
        'where' => 'entry_id = 1',
    ]);
    test_equals('save draft again count', count($drafts), 1);
    test_equals('save draft again title', service_draft_select(1)['data']['title'], '直した下書き');

    // 結果（操作ログが記録されること）
    $logs = model('select_logs', [
        'where' => 'model = ' . db_escape('drafts'),
    ]);
    test_equals('save draft again log', array_column($logs, 'exec'), ['insert', 'update']);

    // 元に戻す
    service_draft_save($data_entry, $entry_modified);
}

// 重ねるテスト
{
    // データ
    $entries = model('select_entries', [
        'where' => 'entries.id = 1',
    ], [
        'associate' => true,
    ]);

    // 確認
    $entry = service_draft_merge($entries[0], service_draft_select(1)['data']);

    // 結果（下書きの項目が置き換わる）
    test_equals('merge draft title', $entry['title'], '下書きのタイトル');
    test_equals('merge draft text', $entry['text'], "下書きの本文\n2行目");
    test_equals('merge draft comment', $entry['comment'], 'closed');
    test_equals('merge draft datetime', $entry['datetime'], '2026-12-02 11:00:00');

    // 結果（下書きに無い項目はそのまま）
    test_equals('merge draft public', $entry['public'], 'none');
    test_equals('merge draft password', $entry['password'], null);

    // 結果（画像のフィールドは今の値を残す）
    $field_sets = $entry['field_sets'];
    ksort($field_sets);
    test_equals('merge draft field_sets', $field_sets, [1 => '下書きの値', 2 => 'photo.jpg']);

    // 結果（カテゴリーは保存済みのひも付けと同じ形。ほかの型のカテゴリーは除く）
    test_equals('merge draft category_sets', array_column($entry['category_sets'], 'category_code'), ['blog']);
    test_equals('merge draft category_sets id', array_column($entry['category_sets'], 'category_id'), [2]);
    test_equals('merge draft category_sets name', $entry['category_sets'][0]['category_name'], 'ブログ');

    // 結果（タグは重複と数字でない値を除く）
    test_equals('merge draft tag_sets', array_column($entry['tag_sets'], 'tag_code'), ['js']);
    test_equals('merge draft tag_sets name', $entry['tag_sets'][0]['tag_name'], 'JavaScript');
}

// 重ねるテスト（下書きに無いキーは変えない）
{
    // データ
    $entries = model('select_entries', [
        'where' => 'entries.id = 1',
    ], [
        'associate' => true,
    ]);

    // 確認
    $entry = service_draft_merge($entries[0], ['title' => 'タイトルだけ']);

    // 結果
    test_equals('merge draft partial title', $entry['title'], 'タイトルだけ');
    test_equals('merge draft partial text', $entry['text'], '公開中の本文');
    test_equals('merge draft partial category_sets', array_column($entry['category_sets'], 'category_id'), [1]);
    test_equals('merge draft partial field_sets', $entry['field_sets'], $entries[0]['field_sets']);
}

// IDの整理テスト
{
    // 確認
    $ids = service_draft_ids(['1', 2, '2', '0', 'x', '-1', '1.5', [3], null]);

    // 結果
    test_equals('draft ids', $ids, [1, 2]);
}

// 入力画面の情報テスト
{
    // 確認
    $form = service_draft_form(['id' => 1], true);

    // 結果
    test_not_equals('draft form draft', $form['draft'], null);
    test_equals('draft form loaded', $form['loaded'], true);
    test_equals('draft form url', $form['form'], '/admin/entry_form');

    // 確認（読み込んでいない）
    $form = service_draft_form(['id' => 1], false);

    // 結果
    test_equals('draft form not loaded', $form['loaded'], false);

    // 確認（新規登録）
    $form = service_draft_form(['id' => null], true);

    // 結果
    test_equals('draft form new', $form, ['draft' => null, 'loaded' => false, 'form' => null]);
}

// 公開側のプレビューテスト
{
    // 設定を退避
    $backup_method    = $_SERVER['REQUEST_METHOD'] ?? null;
    $backup_get       = $_GET;
    $backup_authority = $GLOBALS['authority'] ?? null;
    $backup_script    = $GLOBALS['_view']['script'] ?? null;

    // ヘッダーの送信はテストの実行中にはできないので、その警告だけを無視する
    set_error_handler(function ($errno, $errstr) {
        return strpos($errstr, 'Cannot modify header information') !== false;
    }, E_WARNING);

    // 確認（投稿者が ?draft を付けて開く。非公開のエントリーでも、下書きを重ねて返す）
    $_SERVER['REQUEST_METHOD'] = 'GET';
    $_GET                      = ['draft' => '1'];
    $GLOBALS['authority']      = ['power' => 2];
    $GLOBALS['_view']['script'] = '';

    $entries = service_draft_preview('entry', 'draft-entry');

    // 結果
    test_equals('preview draft count', count($entries), 1);
    test_equals('preview draft title', $entries[0]['title'], '下書きのタイトル');
    test_equals('preview draft text', $entries[0]['text'], '<p>' . h("下書きの本文\n2行目", true) . '</p>');
    test_equals('preview draft comment', $entries[0]['comment'], 'closed');
    test_contains('preview draft notice', $GLOBALS['_view']['script'], '下書きのプレビューです。');

    // 確認（閲覧者は対象外）
    $GLOBALS['authority'] = ['power' => 1];

    // 結果
    test_equals('preview draft viewer', service_draft_preview('entry', 'draft-entry'), null);

    // 確認（未ログインは対象外）
    $GLOBALS['authority'] = null;

    // 結果
    test_equals('preview draft guest', service_draft_preview('entry', 'draft-entry'), null);

    // 確認（?draft が無ければ対象外）
    $GLOBALS['authority'] = ['power' => 3];
    $_GET                 = [];

    // 結果
    test_equals('preview draft without parameter', service_draft_preview('entry', 'draft-entry'), null);

    // 確認（POSTは対象外）
    $_GET                      = ['draft' => '1'];
    $_SERVER['REQUEST_METHOD'] = 'POST';

    // 結果
    test_equals('preview draft post', service_draft_preview('entry', 'draft-entry'), null);

    // 確認（型が違えば見つからない）
    $_SERVER['REQUEST_METHOD'] = 'GET';

    // 結果
    test_equals('preview draft other type', service_draft_preview('page', 'draft-entry'), null);

    // 設定を戻す
    restore_error_handler();

    $_SERVER['REQUEST_METHOD'] = $backup_method;
    $_GET                      = $backup_get;
    $GLOBALS['authority']      = $backup_authority;
    if ($backup_script === null) {
        unset($GLOBALS['_view']['script']);
    } else {
        $GLOBALS['_view']['script'] = $backup_script;
    }
}

// 下書きの後にエントリーが更新されたテスト
{
    // データ
    model('update_entries', [
        'set'   => [
            'modified' => '2099-01-01 00:00:00',
        ],
        'where' => 'id = 1',
    ]);

    // 確認
    $draft = service_draft_select(1);

    // 結果
    test_equals('draft changed', $draft['changed'], true);
}

// 削除テスト
{
    // 削除
    service_draft_delete(1);

    // 結果
    test_equals('delete draft', service_draft_select(1), null);

    // 結果（操作ログが記録されること）
    $logs = model('select_logs', [
        'where' => 'model = ' . db_escape('drafts'),
    ]);
    test_equals('delete draft log', array_column($logs, 'exec'), ['insert', 'update', 'delete']);
}

// トランザクションを終了
db_rollback();

// 既存データ削除
db_query('TRUNCATE TABLE ' . DATABASE_PREFIX . 'drafts;');
db_query('TRUNCATE TABLE ' . DATABASE_PREFIX . 'entries;');
db_query('TRUNCATE TABLE ' . DATABASE_PREFIX . 'fields;');
db_query('TRUNCATE TABLE ' . DATABASE_PREFIX . 'field_sets;');
db_query('TRUNCATE TABLE ' . DATABASE_PREFIX . 'categories;');
db_query('TRUNCATE TABLE ' . DATABASE_PREFIX . 'category_sets;');
db_query('TRUNCATE TABLE ' . DATABASE_PREFIX . 'attribute_sets;');
db_query('TRUNCATE TABLE ' . DATABASE_PREFIX . 'tags;');
db_query('TRUNCATE TABLE ' . DATABASE_PREFIX . 'tag_sets;');
db_query('TRUNCATE TABLE ' . DATABASE_PREFIX . 'logs;');

// コードカバレッジの記録を終了
if (!isset($_GET['_test'])) {
    service_coverage_output(service_coverage_end(), ['app/services/draft.php']);
}
