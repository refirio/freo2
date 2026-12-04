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

// 既存データ削除
db_query('TRUNCATE TABLE ' . DATABASE_PREFIX . 'tags;');
db_query('TRUNCATE TABLE ' . DATABASE_PREFIX . 'tag_sets;');

// 正常データ
$data_tag = [
    'code' => 'test1',
    'name' => 'テスト1',
    'memo' => 'メモ',
];

// トランザクションを開始
db_transaction();

// 正常値の検証テスト
{
    // 確認
    $test_tag = model('normalize_tags', $data_tag + ['id' => '']);
    $warnings = model('validate_tags', $test_tag);

    // 結果
    test_equals('validate tag', $warnings, []);
}

// コードの検証テスト
{
    // 確認（必須）
    $warnings = model('validate_tags', ['code' => ''] + $data_tag);
    test_equals('validate tag code required', array_keys($warnings), ['code']);

    // 確認（半角英数字。/ は使えない）
    $warnings = model('validate_tags', ['code' => 'テスト'] + $data_tag);
    test_equals('validate tag code alpha', array_keys($warnings), ['code']);

    $warnings = model('validate_tags', ['code' => 'a/b'] + $data_tag);
    test_equals('validate tag code slash', array_keys($warnings), ['code']);

    // 確認（2文字以上80文字以内）
    $warnings = model('validate_tags', ['code' => str_repeat('a', 1)] + $data_tag);
    test_equals('validate tag code min', array_keys($warnings), ['code']);

    $warnings = model('validate_tags', ['code' => str_repeat('a', 2)] + $data_tag);
    test_equals('validate tag code min ok', $warnings, []);

    $warnings = model('validate_tags', ['code' => str_repeat('a', 80)] + $data_tag);
    test_equals('validate tag code max ok', $warnings, []);

    $warnings = model('validate_tags', ['code' => str_repeat('a', 81)] + $data_tag);
    test_equals('validate tag code max', array_keys($warnings), ['code']);
}

// 名前の検証テスト
{
    // 確認（必須）
    $warnings = model('validate_tags', ['name' => ''] + $data_tag);
    test_equals('validate tag name required', array_keys($warnings), ['name']);

    // 確認（20文字以内）
    $warnings = model('validate_tags', ['name' => str_repeat('あ', 20)] + $data_tag);
    test_equals('validate tag name max ok', $warnings, []);

    $warnings = model('validate_tags', ['name' => str_repeat('あ', 21)] + $data_tag);
    test_equals('validate tag name max', array_keys($warnings), ['name']);
}

// 登録テスト
{
    // 登録
    $test_tag = model('normalize_tags', $data_tag + ['id' => '']);
    model('insert_tags', [
        'values' => [
            'code' => $test_tag['code'],
            'name' => $test_tag['name'],
            'memo' => $test_tag['memo'],
            'sort' => $test_tag['sort'],
        ],
    ]);

    // 結果
    $tags = model('select_tags', [
        'order_by' => 'tags.id',
    ]);

    test_equals('insert tag', count($tags), 1);
    test_equals('insert tag code', $tags[0]['code'], 'test1');
    test_equals('insert tag sort', intval($tags[0]['sort']), 1);
}

// 登録したタグのIDを取得
$tags = model('select_tags', [
    'select'   => 'tags.id',
    'order_by' => 'tags.id DESC',
    'limit'    => 1,
]);
$inserted_id = intval($tags[0]['id']);

// 並び順の自動採番テスト
{
    // 確認（新規なら、今の最大値の次）
    $test_tag = model('normalize_tags', ['id' => '', 'code' => 'test2', 'name' => 'テスト2']);
    test_equals('normalize tag sort', intval($test_tag['sort']), 2);

    // 確認（編集なら補わない）
    $test_tag = model('normalize_tags', ['id' => $inserted_id, 'code' => 'test1', 'name' => 'テスト1']);
    test_equals('normalize tag sort (edit)', isset($test_tag['sort']), false);
}

// 重複の検証テスト
{
    // 確認（同じコード）
    $warnings = model('validate_tags', ['id' => '', 'code' => 'test1', 'name' => '別の名前']);
    test_equals('validate tag code duplicate', array_keys($warnings), ['code']);

    // 確認（同じ名前。大文字・小文字の違いも重複にする）
    $warnings = model('validate_tags', ['id' => '', 'code' => 'other', 'name' => 'テスト1']);
    test_equals('validate tag name duplicate', array_keys($warnings), ['name']);

    model('insert_tags', [
        'values' => [
            'code' => 'php',
            'name' => 'PHP',
            'sort' => 2,
        ],
    ]);
    $warnings = model('validate_tags', ['id' => '', 'code' => 'php2', 'name' => 'php']);
    test_equals('validate tag name duplicate (case)', array_keys($warnings), ['name']);

    // 確認（編集中の自分自身は重複にしない）
    $warnings = model('validate_tags', ['id' => $inserted_id, 'code' => 'test1', 'name' => 'テスト1']);
    test_equals('validate tag duplicate (self)', $warnings, []);

    // 確認（重複を確かめない指定）
    $warnings = model('validate_tags', ['id' => '', 'code' => 'test1', 'name' => 'テスト1'], ['duplicate' => false]);
    test_equals('validate tag duplicate (off)', $warnings, []);
}

// 更新テスト
{
    // 更新
    model('update_tags', [
        'set'   => [
            'name' => 'テスト1改',
        ],
        'where' => [
            'id = :id',
            [
                'id' => $inserted_id,
            ],
        ],
    ]);

    // 結果
    $tags = model('select_tags', [
        'where' => 'tags.id = ' . $inserted_id,
    ]);

    test_equals('update tag', $tags[0]['name'], 'テスト1改');
}

// 削除テスト
{
    // データ（エントリーとのひも付けと、ほかのタグのひも付け）
    model('insert_tag_sets', [
        'values' => [
            'tag_id'   => $inserted_id,
            'entry_id' => 1,
        ],
    ]);
    model('insert_tag_sets', [
        'values' => [
            'tag_id'   => $inserted_id + 1,
            'entry_id' => 1,
        ],
    ]);

    // 削除
    model('delete_tags', [
        'where' => 'tags.id = ' . $inserted_id,
    ]);

    // 結果（取得できず、コードに接頭辞が付き、ひも付けも消えること）
    $tags = model('select_tags', [
        'where' => 'tags.id = ' . $inserted_id,
    ]);
    test_equals('delete tag', count($tags), 0);

    $tags = db_select([
        'select' => 'code',
        'from'   => DATABASE_PREFIX . 'tags',
        'where'  => 'id = ' . $inserted_id,
    ]);
    test_regexp('delete tag code', $tags[0]['code'], '^DELETED \d{14} test1$');

    $tag_sets = model('select_tag_sets', [
        'order_by' => 'tag_id',
    ]);
    test_equals('delete tag (tag_sets)', array_map('intval', array_column($tag_sets, 'tag_id')), [$inserted_id + 1]);
}

// 削除後の再登録テスト
{
    // 確認（削除したタグと同じコード・名前で登録できること）
    $warnings = model('validate_tags', ['id' => '', 'code' => 'test1', 'name' => 'テスト1改']);
    test_equals('validate tag after delete', $warnings, []);
}

// ひも付けの取得テスト
{
    // データ（並び順が逆の2つのタグを、同じエントリーに付ける）
    model('insert_tags', [
        'values' => [
            'code' => 'second',
            'name' => '後',
            'sort' => 20,
        ],
    ]);
    $second_id = intval(db_last_insert_id());
    model('insert_tags', [
        'values' => [
            'code' => 'first',
            'name' => '先',
            'sort' => 10,
        ],
    ]);
    $first_id = intval(db_last_insert_id());

    model('insert_tag_sets', [
        'values' => [
            'tag_id'   => $second_id,
            'entry_id' => 2,
        ],
    ]);
    model('insert_tag_sets', [
        'values' => [
            'tag_id'   => $first_id,
            'entry_id' => 2,
        ],
    ]);

    // 取得
    $tag_sets = model('select_tag_sets', [
        'where' => 'tag_sets.entry_id = 2',
    ], [
        'associate' => true,
    ]);

    // 結果（タグの並び順で、コードと名前が付くこと）
    test_equals('select tag_sets (associate)', array_column($tag_sets, 'tag_code'), ['first', 'second']);
    test_equals('select tag_sets (associate name)', array_column($tag_sets, 'tag_name'), ['先', '後']);

    // 結果（削除したタグは出ないこと）
    model('delete_tags', [
        'where' => 'tags.id = ' . $first_id,
    ], [
        'tag' => false,
    ]);
    $tag_sets = model('select_tag_sets', [
        'where' => 'tag_sets.entry_id = 2',
    ], [
        'associate' => true,
    ]);
    test_equals('select tag_sets (deleted tag)', array_column($tag_sets, 'tag_code'), ['second']);
}

// 関連データの削除（該当なし）テスト
{
    // 削除
    $resource = model('delete_tags', [
        'where' => 'tags.code = ' . db_escape('not_exist'),
    ]);

    // 結果（エラーにならないこと）
    test_equals('delete tags (no target)', (bool)$resource, true);
}

// 初期値テスト
{
    // 結果（テーブルの列と、初期値のキーが一致すること）
    $columns = db_select([
        'select' => 'COLUMN_NAME',
        'from'   => 'information_schema.COLUMNS',
        'where'  => 'TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ' . db_escape(DATABASE_PREFIX . 'tags'),
        'order_by' => 'ORDINAL_POSITION',
    ]);

    test_equals('default tags keys', array_keys(model('default_tags')), array_column($columns, 'COLUMN_NAME'));
}

// トランザクションを終了
db_rollback();

// 既存データ削除
db_query('TRUNCATE TABLE ' . DATABASE_PREFIX . 'tags;');
db_query('TRUNCATE TABLE ' . DATABASE_PREFIX . 'tag_sets;');

// コードカバレッジの記録を終了
if (!isset($_GET['_test'])) {
    $coverages = service_coverage_end();

    service_coverage_output($coverages, [
        'app/models/tags.php',
        'app/models/tag_sets.php',
    ]);
}
