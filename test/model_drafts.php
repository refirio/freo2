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
model('field_sets.php');
model('category_sets.php');
model('attribute_sets.php');
model('tag_sets.php');

// 既存データ削除
db_query('TRUNCATE TABLE ' . DATABASE_PREFIX . 'drafts;');
db_query('TRUNCATE TABLE ' . DATABASE_PREFIX . 'entries;');

// 正常データ
$data_draft = [
    'entry_id' => 1,
    'user_id'  => 1,
    'base'     => '2026-12-01 10:00:00',
    'data'     => json_encode(['title' => '下書きのタイトル', 'text' => '下書きの本文'], JSON_UNESCAPED_UNICODE),
];

// トランザクションを開始
db_transaction();

// 下書きの元にするエントリーを登録
test_draft_entry('draft-test1');
test_draft_entry('draft-test2');

// 検証（正常）テスト
{
    // 確認
    $warnings = model('validate_drafts', $data_draft);

    // 結果
    test_equals('validate draft', $warnings, []);
}

// エントリーの必須テスト
{
    // データ
    $test_draft = $data_draft;
    $test_draft['entry_id'] = '';

    // 確認
    $warnings = model('validate_drafts', $test_draft);

    // 結果
    test_equals('validate required draft entry_id', count($warnings), 1);
    test_array_haskey('validate required draft entry_id key', $warnings, 'entry_id');
}

// エントリーの形式テスト
{
    // データ
    $test_draft = $data_draft;
    $test_draft['entry_id'] = 'abc';

    // 確認
    $warnings = model('validate_drafts', $test_draft);

    // 結果
    test_equals('validate numeric draft entry_id', count($warnings), 1);
    test_array_haskey('validate numeric draft entry_id key', $warnings, 'entry_id');
}

// 内容の必須テスト
{
    // データ
    $test_draft = $data_draft;
    $test_draft['data'] = '';

    // 確認
    $warnings = model('validate_drafts', $test_draft);

    // 結果
    test_equals('validate required draft data', count($warnings), 1);
    test_array_haskey('validate required draft data key', $warnings, 'data');
}

// 内容の書式テスト（JSONの配列でなければ警告）
{
    foreach (['abc', '"text"', '1'] as $value) {
        // データ
        $test_draft = $data_draft;
        $test_draft['data'] = $value;

        // 確認
        $warnings = model('validate_drafts', $test_draft);

        // 結果
        test_equals('validate format draft data ' . $value, count($warnings), 1);
    }
}

// 登録テスト
{
    // 登録
    $resource = model('insert_drafts', [
        'values' => $data_draft,
    ]);

    // 結果
    test_not_equals('insert draft', $resource, false);

    $drafts = model('select_drafts', [
        'where' => 'entry_id = 1',
    ]);
    test_equals('insert draft count', count($drafts), 1);
    test_equals('insert draft data', $drafts[0]['data'], $data_draft['data']);
    test_equals('insert draft base', $drafts[0]['base'], '2026-12-01 10:00:00');
    test_not_equals('insert draft created', $drafts[0]['created'], null);
    test_not_equals('insert draft modified', $drafts[0]['modified'], null);
}

// 関連するデータの取得テスト
{
    // 確認
    $drafts = model('select_drafts', [
        'where' => 'drafts.entry_id = 1',
    ], [
        'associate' => true,
    ]);

    // 結果
    test_equals('select draft associate count', count($drafts), 1);
    test_equals('select draft associate entry_code', $drafts[0]['entry_code'], 'draft-test1');
    test_equals('select draft associate entry_title', $drafts[0]['entry_title'], 'エントリー draft-test1');
    test_equals('select draft associate type_code', $drafts[0]['type_code'], 'entry');
    test_array_haskey('select draft associate user_name', $drafts[0], 'user_name');
    test_array_haskey('select draft associate entry_modified', $drafts[0], 'entry_modified');
}

// 編集テスト
{
    // 編集
    $resource = model('update_drafts', [
        'set'   => [
            'data' => json_encode(['title' => '直した下書き'], JSON_UNESCAPED_UNICODE),
        ],
        'where' => 'entry_id = 1',
    ]);

    // 結果
    test_not_equals('update draft', $resource, false);

    $drafts = model('select_drafts', [
        'where' => 'entry_id = 1',
    ]);
    test_equals('update draft data', json_decode($drafts[0]['data'], true), ['title' => '直した下書き']);
}

// 1つのエントリーに下書きは1件だけ（entry_id は一意）
{
    // 確認
    $resource = db_insert([
        'insert_into' => DATABASE_PREFIX . 'drafts',
        'values'      => [
            'created'  => localdate('Y-m-d H:i:s'),
            'modified' => localdate('Y-m-d H:i:s'),
            'entry_id' => 1,
            'data'     => '[]',
        ],
    ], false, false);

    // 結果
    test_equals('unique draft entry_id', (bool)$resource, false);

    $drafts = model('select_drafts', [
        'where' => 'entry_id = 1',
    ]);
    test_equals('unique draft entry_id count', count($drafts), 1);
}

// 削除テスト（物理削除）
{
    // 削除
    $resource = model('delete_drafts', [
        'where' => 'entry_id = 1',
    ]);

    // 結果
    test_not_equals('delete draft', $resource, false);

    $drafts = db_select([
        'from'  => DATABASE_PREFIX . 'drafts',
        'where' => 'entry_id = 1',
    ]);
    test_equals('delete draft physical', count($drafts), 0);
}

// 削除したエントリーの下書きは、関連するデータの取得で返さない
{
    // データ
    model('insert_drafts', [
        'values' => ['entry_id' => 2] + $data_draft,
    ]);
    model('update_entries', [
        'set'   => [
            'deleted' => localdate('Y-m-d H:i:s'),
        ],
        'where' => 'id = 2',
    ]);

    // 確認
    $drafts = model('select_drafts', [
        'where' => 'drafts.entry_id = 2',
    ], [
        'associate' => true,
    ]);

    // 結果
    test_equals('select draft of deleted entry', count($drafts), 0);
}

// 初期値のキーテスト（テーブルの列と一致すること）
{
    // 確認
    $columns = array_column(db_select([
        'select' => 'COLUMN_NAME',
        'from'   => 'information_schema.COLUMNS',
        'where'  => 'TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ' . db_escape(DATABASE_PREFIX . 'drafts'),
    ]), 'COLUMN_NAME');
    $keys = array_keys(model('default_drafts'));

    sort($columns);
    sort($keys);

    // 結果
    test_equals('default draft keys', $keys, $columns);
}

// トランザクションを終了
db_rollback();

// エントリーの削除で、下書きも削除されるテスト（エントリーのモデルのオプション）
{
    db_transaction();

    // データ
    test_draft_entry('draft-test3');
    test_draft_entry('draft-test4');

    $entries = model('select_entries', [
        'select'   => 'id',
        'where'    => 'code IN(' . db_escape('draft-test3') . ', ' . db_escape('draft-test4') . ')',
        'order_by' => 'id',
    ]);
    $id3 = intval($entries[0]['id']);
    $id4 = intval($entries[1]['id']);

    model('insert_drafts', [
        'values' => ['entry_id' => $id3] + $data_draft,
    ]);
    model('insert_drafts', [
        'values' => ['entry_id' => $id4] + $data_draft,
    ]);

    // 削除（既定は下書きも消す）
    model('delete_entries', [
        'where' => 'id = ' . $id3,
    ]);

    // 削除（draft を false にすると残る）
    model('delete_entries', [
        'where' => 'id = ' . $id4,
    ], [
        'draft' => false,
    ]);

    // 結果
    $drafts = model('select_drafts', [
        'select' => 'entry_id',
        'where'  => 'entry_id IN(' . $id3 . ', ' . $id4 . ')',
    ]);
    test_equals('delete entry with draft', array_map('intval', array_column($drafts, 'entry_id')), [$id4]);

    db_rollback();
}

// 既存データ削除
db_query('TRUNCATE TABLE ' . DATABASE_PREFIX . 'drafts;');
db_query('TRUNCATE TABLE ' . DATABASE_PREFIX . 'entries;');

// コードカバレッジの記録を終了
if (!isset($_GET['_test'])) {
    service_coverage_output(service_coverage_end(), ['app/models/drafts.php']);
}

/**
 * 下書きの元にするエントリーを登録
 *
 * @param string $code
 *
 * @return void
 */
function test_draft_entry($code)
{
    model('insert_entries', [
        'values' => [
            'type_id'   => 1,
            'approved'  => 1,
            'public'    => 'all',
            'datetime'  => '2026-12-01 10:00:00',
            'code'      => $code,
            'title'     => 'エントリー ' . $code,
            'text'      => '本文',
            'text_type' => 'textarea',
            'comment'   => 'closed',
        ],
    ]);
}
