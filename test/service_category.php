<?php

// 設定ファイルを読み込み
import('app/config.php');

// コードカバレッジの記録を開始
if (!isset($_GET['_test'])) {
    service('coverage.php');
    service_coverage_start();
}

// ライブラリを読み込み
model('categories.php');
model('category_sets.php');
model('logs.php');
service('category.php');

// リクエスト情報を用意
$_SERVER['REMOTE_ADDR']     = '127.0.0.1';
$_SERVER['HTTP_USER_AGENT'] = 'freo/2';

// 既存データ削除
db_query('TRUNCATE TABLE ' . DATABASE_PREFIX . 'categories;');
db_query('TRUNCATE TABLE ' . DATABASE_PREFIX . 'logs;');

// 正常データ
$data_category = [
    'type_id' => 1,
    'code'    => 'test1',
    'name'    => 'テスト1',
    'sort'    => 1,
];
$data_categories = [
    [
        'type_id' => 1,
        'code'    => 'sort1',
        'name'    => '分類1',
        'sort'    => 1,
    ],
    [
        'type_id' => 1,
        'code'    => 'sort2',
        'name'    => '分類2',
        'sort'    => 2,
    ],
    [
        'type_id' => 1,
        'code'    => 'sort3',
        'name'    => '分類3',
        'sort'    => 3,
    ],
];

// トランザクションを開始
db_transaction();

// 正常登録テスト
{
    // データ
    $test_category = $data_category;

    // 登録
    $test_category = model('normalize_categories', $test_category);
    $warnings      = model('validate_categories', $test_category);
    if (empty($warnings)) {
        service_category_insert([
            'values' => $test_category,
        ]);
    } else {
        debug($warnings);
    }

    // 結果
    $categories = model('select_categories', [
        'select'   => 'type_id, code, name, sort',
        'order_by' => 'id DESC',
        'limit'    => 10,
    ]);

    $inserted_data = array_shift($categories);
    $test_data     = [
        $inserted_data,
    ];
    test_array_subset('insert category', $test_data, $test_category);

    // 結果（操作ログが記録されること）
    $logs = model('select_logs', [
        'order_by' => 'id DESC',
    ]);

    test_equals('insert category log', count($logs), 1);
    test_equals('insert category log model', $logs[0]['model'], 'categories');
    test_equals('insert category log exec', $logs[0]['exec'], 'insert');
    test_equals('insert category log ip', $logs[0]['ip'], '127.0.0.1');
    test_equals('insert category log user_id', $logs[0]['user_id'], null);
}

// 登録したカテゴリーのIDを取得
$categories = model('select_categories', [
    'select'   => 'id',
    'order_by' => 'id DESC',
    'limit'    => 1,
]);
$inserted_id = $categories[0]['id'];

// 更新テスト
{
    // データ
    $test_category = $data_category;
    $test_category['code'] = 'test2';
    $test_category['name'] = 'テスト2';
    $test_category['sort'] = 2;

    // 更新
    $test_category = model('normalize_categories', $test_category);
    $warnings      = model('validate_categories', $test_category);
    if (empty($warnings)) {
        service_category_update([
            'set'   => $test_category,
            'where' => [
                'code = :code',
                [
                    'code' => 'test1',
                ],
            ],
        ]);
    } else {
        debug($warnings);
    }

    // 結果
    $categories = model('select_categories', [
        'select'   => 'type_id, code, name, sort',
        'order_by' => 'id DESC',
        'limit'    => 10,
    ]);

    $updated_data = array_shift($categories);
    $test_data    = [
        $updated_data,
    ];
    test_array_subset('update categories', $test_data, $test_category);

    // 結果（操作ログが記録されること）
    $logs = model('select_logs', [
        'where' => [
            'exec = :exec',
            [
                'exec' => 'update',
            ],
        ],
        'order_by' => 'id DESC',
    ]);

    test_equals('update category log', count($logs), 1);
    test_equals('update category log model', $logs[0]['model'], 'categories');
}

// 最終編集日時の確認テスト
{
    // データ（編集フォームからの入力を想定し、検証には id を含める。id が無いとコードの重複チェックが自分自身を検出してしまう）
    $test_category = $data_category;
    $test_category['id']   = $inserted_id;
    $test_category['code'] = 'test2';
    $test_category['name'] = 'テスト3';

    // 更新（編集開始後に更新されていないので、競合とは判定されない）
    $test_category = model('normalize_categories', $test_category);
    $warnings      = model('validate_categories', $test_category);
    if (empty($warnings)) {
        service_category_update([
            'set'   => [
                'type_id' => $test_category['type_id'],
                'code'    => $test_category['code'],
                'name'    => $test_category['name'],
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
    } else {
        debug($warnings);
    }

    // 結果
    $categories = model('select_categories', [
        'select' => 'name',
        'where'  => 'id = ' . intval($inserted_id),
    ]);

    test_equals('update categories (modified check)', $categories[0]['name'], 'テスト3');
}

// 操作ログの重複抑止テスト
{
    // 結果（service_log_record() は同じ model と exec の組み合わせを1リクエストにつき1回しか記録しない。直前の更新でも exec が update のため、ログは増えない）
    $logs = model('select_logs', [
        'order_by' => 'id DESC',
    ]);

    test_equals('record category log once', count($logs), 2);
}

// 削除テスト
{
    // 削除
    service_category_delete([
        'where' => [
            'code = :code',
            [
                'code' => 'test2',
            ],
        ],
    ]);

    // 結果
    $categories = model('select_categories', [
        'order_by' => 'id DESC',
        'limit'    => 10,
    ]);

    test_equals('delete categories', count($categories), 0);

    // 結果（操作ログが記録されること）
    $logs = model('select_logs', [
        'where' => [
            'exec = :exec',
            [
                'exec' => 'delete',
            ],
        ],
        'order_by' => 'id DESC',
    ]);

    test_equals('delete category log', count($logs), 1);
    test_equals('delete category log model', $logs[0]['model'], 'categories');
}

// トランザクションを終了
db_rollback();

// 既存データ削除
db_query('TRUNCATE TABLE ' . DATABASE_PREFIX . 'categories;');
db_query('TRUNCATE TABLE ' . DATABASE_PREFIX . 'logs;');

// トランザクションを開始
db_transaction();

// 並び順の一括変更テスト
{
    // 登録
    foreach ($data_categories as $category) {
        $category = model('normalize_categories', $category);
        $warnings = model('validate_categories', $category);
        if (empty($warnings)) {
            service_category_insert([
                'values' => $category,
            ]);
        } else {
            debug($warnings);
        }
    }

    // 結果
    $categories = model('select_categories', [
        'select'   => 'id, sort',
        'order_by' => 'id',
    ]);

    test_equals('sort categories (before)', array_column($categories, 'sort'), [1, 2, 3]);

    // 並び順を更新（IDは決め打ちにせず、登録済みのものを使う）
    $ids = array_column($categories, 'id');

    service_category_sort([
        $ids[0] => 3,
        $ids[1] => 2,
        $ids[2] => 1,
    ]);

    // 結果
    $categories = model('select_categories', [
        'select'   => 'sort',
        'order_by' => 'id',
    ]);

    test_equals('sort categories (after)', array_column($categories, 'sort'), [3, 2, 1]);

    // 結果（不正な値は無視されること）
    service_category_sort([
        $ids[0] => 'あ', // 並び順が数字でない
        'あ'    => 1,    // IDが不正
    ]);

    $categories = model('select_categories', [
        'select'   => 'sort',
        'order_by' => 'id',
    ]);

    test_equals('sort categories (invalid)', array_column($categories, 'sort'), [3, 2, 1]);
}

// トランザクションを終了
db_rollback();

// 既存データ削除
db_query('TRUNCATE TABLE ' . DATABASE_PREFIX . 'categories;');
db_query('TRUNCATE TABLE ' . DATABASE_PREFIX . 'logs;');

// トランザクションを開始
db_transaction();

// 階層のテスト
{
    // データ（並び順は、兄弟の中の順に効く。news/tech/ai の親は、途中の news/tech があるので news/tech。books/novel/sf は books/novel が無いので books。page の型（2）の news/sports は、エントリーの型の news を親にしない）
    foreach ([
        [1, 'news',          'ニュース', 2],
        [1, 'news/tech/ai',  'AI',       1],
        [1, 'books/novel/sf', 'SF',      4],
        [1, 'news/tech',     '技術',     3],
        [1, 'books',         '本',       1],
        [1, 'news/life',     '生活',     2],
        [2, 'news/sports',   'スポーツ', 5],
    ] as list($type_id, $code, $name, $sort)) {
        model('insert_categories', [
            'values' => [
                'type_id' => $type_id,
                'code'    => $code,
                'name'    => $name,
                'sort'    => $sort,
            ],
        ]);
    }

    // 確認
    $categories = service_category_tree(model('select_categories', [
        'order_by' => 'sort, id',
    ]));

    // 結果（親の直後に子を並べ、兄弟は並び順のまま）
    test_equals('category tree order', array_column($categories, 'code'), ['books', 'books/novel/sf', 'news', 'news/life', 'news/tech', 'news/tech/ai', 'news/sports']);
    test_equals('category tree parent', array_column($categories, 'parent', 'code'), [
        'books'          => null,
        'books/novel/sf' => 'books',
        'news'           => null,
        'news/life'      => 'news',
        'news/tech'      => 'news',
        'news/tech/ai'   => 'news/tech',
        'news/sports'    => null,
    ]);
    test_equals('category tree depth', array_column($categories, 'depth', 'code'), [
        'books'          => 0,
        'books/novel/sf' => 1,
        'news'           => 0,
        'news/life'      => 1,
        'news/tech'      => 1,
        'news/tech/ai'   => 2,
        'news/sports'    => 0,
    ]);
    test_equals('category tree (empty)', service_category_tree([]), []);

    // 結果（親のコード。同じ型の、存在する最も近い祖先）
    test_equals('category parent', service_category_parent('news/tech/ai', 1), 'news/tech');
    test_equals('category parent (nearest)', service_category_parent('books/novel/sf', 1), 'books');
    test_equals('category parent (other type)', service_category_parent('news/sports', 2), null);
    test_equals('category parent (root)', service_category_parent('news', 1), null);
    test_equals('category parent (new code)', service_category_parent('news/tech/web', 1), 'news/tech');
    test_equals('category parent (empty)', service_category_parent('', 1), null);

    // 結果（パンくずの親カテゴリーは、トップに近い順）
    test_equals('category parents', array_column(service_category_parents('news/tech/ai'), 'code'), ['news', 'news/tech', 'news/tech/ai']);
    test_equals('category parents (null)', service_category_parents(null), []);
    test_equals('category parents (unknown)', service_category_parents('unknown'), []);

    // 結果（一覧のURL）
    test_equals('category list url', service_category_list('ok=post', null), '/admin/category?ok=post');
    test_equals('category list url (parent)', service_category_list('ok=post', 'news/tech'), '/admin/category?ok=post&parent=news%2Ftech');
}

// トランザクションを終了
db_rollback();

// 既存データ削除
db_query('TRUNCATE TABLE ' . DATABASE_PREFIX . 'categories;');
db_query('TRUNCATE TABLE ' . DATABASE_PREFIX . 'logs;');

// コードカバレッジの記録を終了
if (!isset($_GET['_test'])) {
    $coverages = service_coverage_end();

    service_coverage_output($coverages, [
        'app/services/category.php',
    ]);
}
