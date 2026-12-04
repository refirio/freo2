<?php

// 設定ファイルを読み込み
import('app/config.php');

// コードカバレッジの記録を開始
if (!isset($_GET['_test'])) {
    service('coverage.php');
    service_coverage_start();
}

// ライブラリを読み込み
model('tags.php');
model('tag_sets.php');
model('logs.php');
service('tag.php');

// リクエスト情報を用意
$_SERVER['REMOTE_ADDR']     = '127.0.0.1';
$_SERVER['HTTP_USER_AGENT'] = 'freo/2';

// 既存データ削除
db_query('TRUNCATE TABLE ' . DATABASE_PREFIX . 'tags;');
db_query('TRUNCATE TABLE ' . DATABASE_PREFIX . 'tag_sets;');
db_query('TRUNCATE TABLE ' . DATABASE_PREFIX . 'logs;');

// 正常データ
$data_tag = [
    'code' => 'test1',
    'name' => 'テスト1',
    'sort' => 1,
];

// トランザクションを開始
db_transaction();

// 登録テスト
{
    // 登録
    service_tag_insert([
        'values' => $data_tag,
    ]);

    // 結果
    $tags = model('select_tags', [
        'select' => 'tags.code, tags.name',
    ]);
    test_equals('insert tag', $tags, [['code' => 'test1', 'name' => 'テスト1']]);

    // 結果（操作ログが記録されること）
    $logs = model('select_logs', [
        'order_by' => 'id DESC',
    ]);
    test_equals('insert tag log', count($logs), 1);
    test_equals('insert tag log model', $logs[0]['model'], 'tags');
    test_equals('insert tag log exec', $logs[0]['exec'], 'insert');
}

// 登録したタグのIDを取得
$tags = model('select_tags', [
    'select' => 'tags.id',
]);
$inserted_id = intval($tags[0]['id']);

// 更新テスト（最終編集日時の確認。編集開始後に更新されていないので、競合とは判定されない）
{
    // 更新
    service_tag_update([
        'set'   => [
            'name' => 'テスト2',
        ],
        'where' => [
            'id = :id',
            [
                'id' => $inserted_id,
            ],
        ],
    ], [
        'id'     => $inserted_id,
        'update' => localdate('Y-m-d H:i:s'),
    ]);

    // 結果
    $tags = model('select_tags', [
        'select' => 'tags.name',
    ]);
    test_equals('update tag', $tags[0]['name'], 'テスト2');

    $logs = model('select_logs', [
        'where'    => 'exec = ' . db_escape('update'),
        'order_by' => 'id DESC',
    ]);
    test_equals('update tag log', count($logs), 1);
}

// 削除テスト
{
    // データ
    model('insert_tag_sets', [
        'values' => [
            'tag_id'   => $inserted_id,
            'entry_id' => 1,
        ],
    ]);

    // 削除
    service_tag_delete([
        'where' => 'tags.id = ' . $inserted_id,
    ]);

    // 結果（タグとひも付けが消え、操作ログが記録されること）
    test_equals('delete tag', model('select_tags', []), []);
    test_equals('delete tag (tag_sets)', model('select_tag_sets', []), []);

    $logs = model('select_logs', [
        'where'    => 'exec = ' . db_escape('delete'),
        'order_by' => 'id DESC',
    ]);
    test_equals('delete tag log', count($logs), 1);
    test_equals('delete tag log model', $logs[0]['model'], 'tags');
}

// トランザクションを終了
db_rollback();

// 既存データ削除
db_query('TRUNCATE TABLE ' . DATABASE_PREFIX . 'tags;');
db_query('TRUNCATE TABLE ' . DATABASE_PREFIX . 'tag_sets;');
db_query('TRUNCATE TABLE ' . DATABASE_PREFIX . 'logs;');

// トランザクションを開始
db_transaction();

// 並び順の一括変更テスト
{
    // 登録
    foreach ([['sort1', '分類1'], ['sort2', '分類2'], ['sort3', '分類3']] as $index => $tag) {
        service_tag_insert([
            'values' => [
                'code' => $tag[0],
                'name' => $tag[1],
                'sort' => $index + 1,
            ],
        ]);
    }

    $tags = model('select_tags', [
        'select'   => 'tags.id, tags.sort',
        'order_by' => 'tags.id',
    ]);
    $ids  = array_column($tags, 'id');

    // 並び順を更新
    service_tag_sort([
        $ids[0] => 3,
        $ids[1] => 2,
        $ids[2] => 1,
    ]);

    $tags = model('select_tags', [
        'select'   => 'tags.sort',
        'order_by' => 'tags.id',
    ]);
    test_equals('sort tags', array_map('intval', array_column($tags, 'sort')), [3, 2, 1]);

    // 結果（不正な値は無視されること）
    service_tag_sort([
        $ids[0] => 'あ',
        'あ'    => 1,
    ]);

    $tags = model('select_tags', [
        'select'   => 'tags.sort',
        'order_by' => 'tags.id',
    ]);
    test_equals('sort tags (invalid)', array_map('intval', array_column($tags, 'sort')), [3, 2, 1]);
}

// トランザクションを終了
db_rollback();

// 既存データ削除
db_query('TRUNCATE TABLE ' . DATABASE_PREFIX . 'tags;');
db_query('TRUNCATE TABLE ' . DATABASE_PREFIX . 'tag_sets;');
db_query('TRUNCATE TABLE ' . DATABASE_PREFIX . 'logs;');

// コードカバレッジの記録を終了
if (!isset($_GET['_test'])) {
    $coverages = service_coverage_end();

    service_coverage_output($coverages, [
        'app/services/tag.php',
    ]);
}
