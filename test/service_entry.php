<?php

// 設定ファイルを読み込み
import('app/config.php');

// コードカバレッジの記録を開始
if (!isset($_GET['_test'])) {
    service('coverage.php');
    service_coverage_start();
}

// ライブラリを読み込み
model('entries.php');
model('fields.php');
model('field_sets.php');
model('categories.php');
model('category_sets.php');
model('attributes.php');
model('attribute_sets.php');
model('tags.php');
model('tag_sets.php');
model('drafts.php');
model('logs.php');
model('types.php');
service('entry.php');

// リクエスト情報を用意
$_SERVER['REMOTE_ADDR']     = '127.0.0.1';
$_SERVER['HTTP_USER_AGENT'] = 'freo/2';

// パスワード認証時の表示を固定する（設定によって結果が変わらないようにする）
$setting_title = $GLOBALS['setting']['restricted_password_title'] ?? null;
$setting_text  = $GLOBALS['setting']['restricted_password_text']  ?? null;

$GLOBALS['setting']['restricted_password_title'] = '要認証: ';
$GLOBALS['setting']['restricted_password_text']  = '<p>パスワード認証により公開されます。</p>';

// 既存データ削除
db_query('TRUNCATE TABLE ' . DATABASE_PREFIX . 'entries;');
db_query('TRUNCATE TABLE ' . DATABASE_PREFIX . 'attributes;');
db_query('TRUNCATE TABLE ' . DATABASE_PREFIX . 'attribute_sets;');
db_query('TRUNCATE TABLE ' . DATABASE_PREFIX . 'logs;');
db_query('TRUNCATE TABLE ' . DATABASE_PREFIX . 'tags;');
db_query('TRUNCATE TABLE ' . DATABASE_PREFIX . 'tag_sets;');

// 公開範囲の確認用データ（登録順に取得されるため、この順序が取得結果の順序になる）
$data_entries = [
    [
        'code'      => 'pub_all',
        'public'    => 'all',
        'text'      => "1行目\n2行目",
        'text_type' => 'textarea',
        'pictures'  => "a.jpg\nb.jpg",
        'thumbnail' => 'thumb.jpg',
    ],
    [
        'code'   => 'pub_user',
        'public' => 'user',
    ],
    [
        'code'   => 'pub_attribute',
        'public' => 'attribute',
    ],
    [
        'code'   => 'pub_attribute_other',
        'public' => 'attribute',
    ],
    [
        'code'      => 'pub_password',
        'public'    => 'password',
        'password'  => 'abcd',
        'text'      => '<p>認証後の本文です。</p>',
        'pictures'  => "a.jpg\nb.jpg",
        'thumbnail' => 'thumb.jpg',
    ],
    [
        'code'   => 'pub_none',
        'public' => 'none',
    ],
    [
        'code'     => 'pub_unapproved',
        'approved' => 0,
    ],
    [
        'code'         => 'pub_future',
        'public_begin' => '2099-01-01 00:00:00',
    ],
    [
        'code'       => 'pub_past',
        'public_end' => '2000-01-01 00:00:00',
    ],
    [
        'code'         => 'pub_period',
        'public_begin' => '2000-01-01 00:00:00',
        'public_end'   => '2099-01-01 00:00:00',
    ],
    [
        'code'      => 'pub_text_none',
        'text'      => '表示されない本文',
        'text_type' => 'none',
    ],
    [
        'code'    => 'pub_page',
        'type_id' => 2,
    ],
];

// トランザクションを開始
db_transaction();

// 前提データを登録（エントリー・属性）
$entry_ids = [];
foreach ($data_entries as $data_entry) {
    model('insert_entries', [
        'values' => test_entry_values($data_entry),
    ]);

    $entries = model('select_entries', [
        'select'   => 'id',
        'order_by' => 'id DESC',
        'limit'    => 1,
    ]);
    $entry_ids[$data_entry['code']] = intval($entries[0]['id']);
}

$attribute_ids = [];
foreach (['テスト属性1', 'テスト属性2'] as $index => $name) {
    model('insert_attributes', [
        'values' => [
            'name'       => $name,
            'filterable' => 0,
            'sort'       => $index + 1,
        ],
    ]);

    $attributes = model('select_attributes', [
        'select'   => 'id',
        'order_by' => 'id DESC',
        'limit'    => 1,
    ]);
    $attribute_ids[] = intval($attributes[0]['id']);
}

model('insert_attribute_sets', [
    'values' => [
        'attribute_id' => $attribute_ids[0],
        'entry_id'     => $entry_ids['pub_attribute'],
    ],
]);
model('insert_attribute_sets', [
    'values' => [
        'attribute_id' => $attribute_ids[1],
        'entry_id'     => $entry_ids['pub_attribute_other'],
    ],
]);

// 公開エントリーの取得（ユーザー登録なし）テスト
{
    // 取得（$GLOBALS['authority'] を用意しない状態が「ユーザー登録なし」にあたる）
    $entries = service_entry_select_published('entry', [
        'order_by' => 'entries.id',
    ]);

    // 結果（「全体に公開」と「パスワード認証で公開」だけが取得されること）
    test_equals('select published entry', array_column($entries, 'code'), ['pub_all', 'pub_password', 'pub_period', 'pub_text_none']);
}

// 公開エントリーの取得（型の絞り込み）テスト
{
    // 取得
    $entries = service_entry_select_published('page', [
        'order_by' => 'entries.id',
    ]);

    // 結果（指定した型のエントリーだけが取得されること）
    test_equals('select published entry (type)', array_column($entries, 'code'), ['pub_page']);
}

// 公開エントリーの取得（条件の追加）テスト
{
    // 取得
    $entries = service_entry_select_published('entry', [
        'where' => [
            'entries.code = :code',
            [
                'code' => 'pub_all',
            ],
        ],
    ]);

    // 結果（指定した条件で絞り込めること）
    test_equals('select published entry (where)', count($entries), 1);
    test_equals('select published entry (where code)', $entries[0]['code'], 'pub_all');
}

// 公開エントリーの取得（条件を追加しても非公開は取得しない）テスト
{
    // 取得
    $entries = service_entry_select_published('entry', [
        'where' => [
            'entries.code = :code',
            [
                'code' => 'pub_none',
            ],
        ],
    ]);

    // 結果（条件を追加しても公開範囲の判定は外れないこと）
    test_equals('select published entry (where none)', count($entries), 0);
}

// パスワード認証エントリーの表示制限テスト
{
    // データ（フィールドの値を1つ持たせる）
    model('insert_fields', [
        'values' => [
            'type_id' => 1,
            'code'    => 'test_password_field',
            'name'    => 'テストフィールド',
            'kind'    => 'file',
            'sort'    => 1,
        ],
    ]);
    $fields = model('select_fields', [
        'where' => 'fields.code = ' . db_escape('test_password_field'),
    ]);
    $password_field_id = intval($fields[0]['id']);

    model('insert_field_sets', [
        'values' => [
            'field_id' => $password_field_id,
            'entry_id' => $entry_ids['pub_password'],
            'text'     => 'secret.pdf',
        ],
    ]);

    // 取得（パスワードを入力していない状態）
    unset($_SESSION['entry_passwords']);

    $entries = service_entry_select_published('entry', [
        'where' => 'entries.code = ' . db_escape('pub_password'),
    ]);

    // 結果（タイトルに文言が付き、本文・画像・サムネイル・フィールドの値が伏せられること）
    test_equals('select published entry (password)', count($entries), 1);
    test_equals('select published entry (password title)', $entries[0]['title'], '要認証: タイトル');
    test_equals('select published entry (password text)', $entries[0]['text'], '<p>パスワード認証により公開されます。</p>');
    test_equals('select published entry (password pictures)', $entries[0]['pictures'], null);
    test_equals('select published entry (password thumbnail)', $entries[0]['thumbnail'], null);
    test_equals('select published entry (password field_sets)', $entries[0]['field_sets'], []);
}

// パスワード認証エントリーの表示（認証後）テスト
{
    // 取得（パスワードを入力した状態）
    $_SESSION['entry_passwords'][$entry_ids['pub_password']] = true;

    $entries = service_entry_select_published('entry', [
        'where' => 'entries.code = ' . db_escape('pub_password'),
    ]);

    unset($_SESSION['entry_passwords']);

    // 結果（本来の内容が表示されること）
    test_equals('select published entry (authorized title)', $entries[0]['title'], 'タイトル');
    test_equals('select published entry (authorized text)', $entries[0]['text'], '<p>認証後の本文です。</p>');
    test_equals('select published entry (authorized pictures)', $entries[0]['pictures'], ['a.jpg', 'b.jpg']);
    test_equals('select published entry (authorized thumbnail)', $entries[0]['thumbnail'], 'thumb.jpg');
    test_equals('select published entry (authorized field_sets)', $entries[0]['field_sets'], [$password_field_id => 'secret.pdf']);
}

// 公開エントリーの取得（型を配列で指定）テスト
{
    // 取得
    $entries = service_entry_select_published(['entry', 'page'], [
        'order_by' => 'entries.id',
    ]);

    // 結果（どれかの型のエントリーが取得されること）
    test_equals('select published entry (types)', array_column($entries, 'code'), ['pub_all', 'pub_password', 'pub_period', 'pub_text_none', 'pub_page']);

    // 取得（空の配列）
    $entries = service_entry_select_published([], [
        'order_by' => 'entries.id',
    ]);

    // 結果（何も取得されないこと）
    test_equals('select published entry (types empty)', $entries, []);
}

// 公開エントリーの取得（条件の文字列に「:」を含む）テスト
{
    // 取得（絞り込みの条件の値に、判定で使う名前と同じ文字列が入っているとき）
    $entries = service_entry_select_published('entry', [
        'where' => 'entries.title != ' . db_escape(':now :type_code'),
    ]);

    // 結果（条件が壊れずに取得できること）
    test_equals('select published entry (colon)', count($entries), 4);
}

// 公開エントリーの取得（条件に OR を含む）テスト
{
    // 取得（括弧で囲まれていない OR を渡したとき）
    $entries = service_entry_select_published('entry', [
        'where' => 'entries.code = ' . db_escape('pub_all') . ' OR entries.code = ' . db_escape('pub_none'),
    ]);

    // 結果（OR が公開範囲の判定を外さないこと）
    test_equals('select published entry (or)', array_column($entries, 'code'), ['pub_all']);
}

// 公開エントリーの検索（パスワード認証の本文）テスト
{
    // データ（認証していない状態）
    $entry_passwords = $_SESSION['entry_passwords'] ?? null;
    unset($_SESSION['entry_passwords']);

    // 取得（伏せている本文の語で探す）
    $filter  = model('filter_entries', ['keyword' => '認証後'], ['associate' => true, 'published' => true]);
    $entries = service_entry_select_published('entry', [
        'where' => $filter['where'],
    ]);

    // 結果（認証していなければ、本文では見つからないこと）
    test_equals('search published password', $entries, []);

    // 取得（タイトルの語で探す）
    $filter  = model('filter_entries', ['keyword' => 'タイトル'], ['associate' => true, 'published' => true]);
    $entries = service_entry_select_published('entry', [
        'where' => $filter['where'] . ' AND entries.code = ' . db_escape('pub_password'),
    ]);

    // 結果（タイトルでは見つかること）
    test_equals('search published password title', count($entries), 1);

    // 取得（認証した状態）
    $_SESSION['entry_passwords'][$entry_ids['pub_password']] = true;

    $filter  = model('filter_entries', ['keyword' => '認証後'], ['associate' => true, 'published' => true]);
    $entries = service_entry_select_published('entry', [
        'where' => $filter['where'],
    ]);

    // 結果（認証していれば、本文で見つかること）
    test_equals('search published password authorized', array_column($entries, 'code'), ['pub_password']);

    // 取得（管理画面と同じく、公開側の制限なし）
    unset($_SESSION['entry_passwords']);

    $filter  = model('filter_entries', ['keyword' => '認証後'], ['associate' => true]);
    $entries = model('select_entries', [
        'where' => $filter['where'],
    ], [
        'associate' => true,
    ]);

    // 結果（本文で見つかること）
    test_equals('search admin password', array_column($entries, 'code'), ['pub_password']);

    // セッションを戻す
    if ($entry_passwords !== null) {
        $_SESSION['entry_passwords'] = $entry_passwords;
    }
}

// 検索できる型テスト
{
    // データ（プラグインのデータを退避して、検索の対象にするものと外すものを用意する）
    $plugins = $GLOBALS['plugin'] ?? null;

    $GLOBALS['plugin'] = [
        'searchable' => [
            'data' => [
                'searchable_item' => [
                    'type' => 'searchable_item',
                    'name' => '検索できる型',
                ],
            ],
        ],
        'private' => [
            'data' => [
                'private_item' => [
                    'type'   => 'private_item',
                    'name'   => '検索しない型',
                    'search' => false,
                ],
            ],
        ],
    ];

    // 取得
    $types = service_entry_search_types();

    // 結果（本体の型と、search に false を書いていないプラグインの型）
    test_equals('search types', array_keys($types), ['entry', 'page', 'searchable_item']);
    test_equals('search types name', $types['searchable_item']['name'], '検索できる型');

    // プラグインのデータを戻す
    if ($plugins === null) {
        unset($GLOBALS['plugin']);
    } else {
        $GLOBALS['plugin'] = $plugins;
    }
}

// ファイルのURLテスト
{
    // データ（設定を退避する）
    $storage_protect = $GLOBALS['config']['storage_protect'];
    $storage_url     = $GLOBALS['config']['storage_url'];

    $GLOBALS['config']['storage_url'] = 'http://example.com';

    // 確認（直接表示する）
    $GLOBALS['config']['storage_protect'] = false;

    $entry_url = app_file_url('entry', 1, 'a.jpg');
    $field_url = app_file_url('field', '1_2', 'b.pdf');
    $multi_url = app_file_url('entry', 1, '%E5%86%99.jpg');

    // 結果（保存先のURLになり、保存したファイル名はもう一度エンコードされること）
    test_equals('file url', $entry_url, 'http://example.com/' . $GLOBALS['config']['file_target']['entry'] . '1/a.jpg');
    test_equals('file url (field)', $field_url, 'http://example.com/' . $GLOBALS['config']['file_target']['field'] . '1_2/b.pdf');
    test_equals('file url (encoded)', $multi_url, 'http://example.com/' . $GLOBALS['config']['file_target']['entry'] . '1/%25E5%2586%2599.jpg');

    // 確認（プログラムを通して表示する）
    $GLOBALS['config']['storage_protect'] = true;

    $entry_url = app_file_url('entry', 1, 'a.jpg');
    $field_url = app_file_url('field', '1_2', 'b.pdf');
    $multi_url = app_file_url('entry', 1, '%E5%86%99.jpg');

    // 結果（/storage/ のURLになること）
    test_equals('file url (protect)', $entry_url, MAIN_FILE . '/storage/entry/1/a.jpg');
    test_equals('file url (protect field)', $field_url, MAIN_FILE . '/storage/field/1_2/b.pdf');
    test_equals('file url (protect encoded)', $multi_url, MAIN_FILE . '/storage/entry/1/%25E5%2586%2599.jpg');

    // 設定を戻す
    $GLOBALS['config']['storage_protect'] = $storage_protect;
    $GLOBALS['config']['storage_url']     = $storage_url;
}

// 公開側で表示できるファイルの判定テスト
{
    // データ（公開のエントリーにもフィールドの値を持たせる）
    model('insert_field_sets', [
        'values' => [
            'field_id' => $password_field_id,
            'entry_id' => $entry_ids['pub_all'],
            'text'     => 'doc.pdf',
        ],
    ]);

    unset($_SESSION['entry_passwords']);

    $entry_target = $GLOBALS['config']['file_target']['entry'];
    $field_target = $GLOBALS['config']['file_target']['field'];
    $all_key      = $entry_ids['pub_all'];
    $field_key    = $entry_ids['pub_all'] . '_' . $password_field_id;

    // 結果（公開のエントリーの画像・サムネイル・フィールドのファイルは、保存先が返ること）
    test_equals('file published', service_entry_file_published('entry', $all_key, 'a.jpg'), $entry_target . $all_key . '/a.jpg');
    test_equals('file published (thumbnail)', service_entry_file_published('entry', $all_key, 'thumb.jpg'), $entry_target . $all_key . '/thumb.jpg');
    test_equals('file published (field)', service_entry_file_published('field', $field_key, 'doc.pdf'), $field_target . $field_key . '/doc.pdf');

    // 結果（エントリーに登録されていないファイルは表示できないこと）
    test_equals('file published (not registered)', service_entry_file_published('entry', $all_key, 'c.jpg'), null);
    test_equals('file published (not registered field)', service_entry_file_published('field', $field_key, 'other.pdf'), null);

    // 結果（公開側で見えないエントリーのファイルは表示できないこと）
    test_equals('file published (user)', service_entry_file_published('entry', $entry_ids['pub_user'], 'a.jpg'), null);
    test_equals('file published (none)', service_entry_file_published('entry', $entry_ids['pub_none'], 'a.jpg'), null);
    test_equals('file published (nothing)', service_entry_file_published('entry', 999999, 'a.jpg'), null);

    // 結果（パスワード認証の前は表示できず、認証すると表示できること）
    $password_key = $entry_ids['pub_password'] . '_' . $password_field_id;

    test_equals('file published (password)', service_entry_file_published('entry', $entry_ids['pub_password'], 'a.jpg'), null);
    test_equals('file published (password field)', service_entry_file_published('field', $password_key, 'secret.pdf'), null);

    $_SESSION['entry_passwords'][$entry_ids['pub_password']] = true;

    test_equals('file published (authorized)', service_entry_file_published('entry', $entry_ids['pub_password'], 'a.jpg'), $entry_target . $entry_ids['pub_password'] . '/a.jpg');
    test_equals('file published (authorized field)', service_entry_file_published('field', $password_key, 'secret.pdf'), $field_target . $password_key . '/secret.pdf');

    unset($_SESSION['entry_passwords']);

    // 結果（対象・キーの形が正しくなければ表示できないこと）
    test_equals('file published (target)', service_entry_file_published('media', $all_key, 'a.jpg'), null);
    test_equals('file published (entry key)', service_entry_file_published('entry', $all_key . 'a', 'a.jpg'), null);
    test_equals('file published (field key)', service_entry_file_published('field', $all_key, 'doc.pdf'), null);
    test_equals('file published (entry key for field)', service_entry_file_published('entry', $field_key, 'a.jpg'), null);
}

// 本文形式の変換テスト
{
    // 取得
    $entries = service_entry_select_published('entry', [
        'where'    => 'entries.code IN(' . db_escape('pub_all') . ', ' . db_escape('pub_period') . ', ' . db_escape('pub_text_none') . ')',
        'order_by' => 'entries.id',
    ]);

    // 結果（複数行入力はエスケープして段落と改行に変換されること）
    test_equals('select published entry (textarea)', $entries[0]['text'], "<p>1行目<br>\n2行目</p>");

    // 結果（HTML直接入力はそのまま出力されること）
    test_equals('select published entry (html)', $entries[1]['text'], '本文');

    // 結果（本文形式が「なし」なら本文を持たないこと）
    test_equals('select published entry (none)', $entries[2]['text'], null);
}

// 画像の変換テスト
{
    // 取得
    $entries = service_entry_select_published('entry', [
        'where' => 'entries.code = ' . db_escape('pub_all'),
    ]);

    // 結果（改行区切りの画像が配列になること）
    test_equals('select published entry (pictures)', $entries[0]['pictures'], ['a.jpg', 'b.jpg']);
}

// 公開エントリーの取得（ゲスト）テスト
{
    // データ（会員登録したユーザーとしてログインしている状態。属性は1つ目だけを持つ）
    $GLOBALS['authority']['power'] = 0;
    $GLOBALS['attributes']         = [$attribute_ids[0]];

    // 取得
    $entries = service_entry_select_published('entry', [
        'order_by' => 'entries.id',
    ]);

    // 結果（「登録ユーザーに公開」と、自分が持つ属性の「指定の属性に公開」が増えること）
    test_equals('select published entry (guest)', array_column($entries, 'code'), ['pub_all', 'pub_user', 'pub_attribute', 'pub_password', 'pub_period', 'pub_text_none']);
}

// 公開エントリーの取得（閲覧者以上）テスト
{
    // データ（管理画面に入れる権限でログインしている状態）
    $GLOBALS['authority']['power'] = 1;

    // 取得
    $entries = service_entry_select_published('entry', [
        'order_by' => 'entries.id',
    ]);

    // 結果（「非公開」以外がすべて取得されること。属性を持たないエントリーも取得できること）
    test_equals('select published entry (authority)', array_column($entries, 'code'), ['pub_all', 'pub_user', 'pub_attribute', 'pub_attribute_other', 'pub_password', 'pub_period', 'pub_text_none']);
}

// 公開エントリーの取得（権限の変化）テスト
{
    // データ（ログアウトした状態に戻す）
    unset($GLOBALS['authority']['power']);
    unset($GLOBALS['attributes']);

    // 取得
    $entries = service_entry_select_published('entry', [
        'order_by' => 'entries.id',
    ]);

    // 結果（最初に判定した権限を保持せず、そのときの権限で判定されること）
    test_equals('select published entry (authority changed)', array_column($entries, 'code'), ['pub_all', 'pub_password', 'pub_period', 'pub_text_none']);
}

// エントリーの登録テスト
{
    // データ
    $test_entry = test_entry_values([
        'code'  => 'test1',
        'title' => 'テスト1',
    ]);

    // 登録
    service_entry_insert([
        'values' => $test_entry,
    ]);

    // 結果
    $entries = model('select_entries', [
        'select' => 'code, title',
        'where'  => 'code = ' . db_escape('test1'),
    ]);

    test_equals('insert entry', count($entries), 1);
    test_equals('insert entry title', $entries[0]['title'], 'テスト1');

    // 結果（操作ログが記録されること）
    $logs = model('select_logs', [
        'where' => 'exec = ' . db_escape('insert'),
    ]);

    test_equals('insert entry log', count($logs), 1);
    test_equals('insert entry log model', $logs[0]['model'], 'entries');
    test_equals('insert entry log ip', $logs[0]['ip'], '127.0.0.1');
}

// 登録したエントリーのIDを取得
$entries = model('select_entries', [
    'select' => 'id',
    'where'  => 'code = ' . db_escape('test1'),
]);
$inserted_id = intval($entries[0]['id']);

// エントリーの更新テスト
{
    // 更新
    service_entry_update([
        'set'   => [
            'title' => 'テスト1改',
        ],
        'where' => [
            'id = :id',
            [
                'id' => $inserted_id,
            ],
        ],
    ], [
        'id' => $inserted_id,
    ]);

    // 結果
    $entries = model('select_entries', [
        'select' => 'title',
        'where'  => 'id = ' . $inserted_id,
    ]);

    test_equals('update entry', $entries[0]['title'], 'テスト1改');

    // 結果（操作ログが記録されること）
    $logs = model('select_logs', [
        'where' => 'exec = ' . db_escape('update'),
    ]);

    test_equals('update entry log', count($logs), 1);
    test_equals('update entry log model', $logs[0]['model'], 'entries');
}

// 最終編集日時の確認テスト
{
    // 更新（編集開始後に更新されていないので、競合とは判定されない）
    service_entry_update([
        'set'   => [
            'title' => 'テスト1改改',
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
    $entries = model('select_entries', [
        'select' => 'title',
        'where'  => 'id = ' . $inserted_id,
    ]);

    test_equals('update entry (modified check)', $entries[0]['title'], 'テスト1改改');
}

// 並び順の一括変更テスト
{
    // データ
    $sort_ids = [
        $entry_ids['pub_all'],
        $entry_ids['pub_user'],
        $entry_ids['pub_none'],
    ];

    // 並び順を更新
    service_entry_sort([
        $sort_ids[0] => 3,
        $sort_ids[1] => 2,
        $sort_ids[2] => 1,
    ]);

    // 結果
    $entries = model('select_entries', [
        'select'   => 'sort',
        'where'    => 'id IN(' . implode(',', $sort_ids) . ')',
        'order_by' => 'id',
    ]);

    test_equals('sort entries', array_column($entries, 'sort'), [3, 2, 1]);

    // 結果（不正な値は無視されること）
    service_entry_sort([
        $sort_ids[0] => 'あ', // 並び順が数字でない
        'あ'         => 1,    // IDが不正
    ]);

    $entries = model('select_entries', [
        'select'   => 'sort',
        'where'    => 'id IN(' . implode(',', $sort_ids) . ')',
        'order_by' => 'id',
    ]);

    test_equals('sort entries (invalid)', array_column($entries, 'sort'), [3, 2, 1]);
}

// 操作ログの重複抑止テスト
{
    // 結果（service_log_record() は同じ model と exec の組み合わせを1リクエストにつき1回しか記録しないため、更新を繰り返してもログは増えない）
    $logs = model('select_logs', [
        'where' => 'exec = ' . db_escape('update'),
    ]);

    test_equals('record entry log once', count($logs), 1);
}

// エントリーの削除テスト
{
    // 削除（ファイルの削除は実際のストレージを操作するため行わない）
    service_entry_delete([
        'where' => [
            'id = :id',
            [
                'id' => $inserted_id,
            ],
        ],
    ], [
        'file' => false,
    ]);

    // 結果
    $entries = model('select_entries', [
        'where' => 'id = ' . $inserted_id,
    ]);

    test_equals('delete entry', count($entries), 0);

    // 結果（操作ログが記録されること）
    $logs = model('select_logs', [
        'where' => 'exec = ' . db_escape('delete'),
    ]);

    test_equals('delete entry log', count($logs), 1);
    test_equals('delete entry log model', $logs[0]['model'], 'entries');
}

// 親のコードの取得テスト
{
    // データ
    $codes = ['about', 'about/staff', 'about/staff/yamada', 'about/history/2026', 'news/2026', 'About'];

    // 結果（直接の親）
    test_equals('parent code', service_entry_parent('about/staff', $codes), 'about');
    test_equals('parent code (deep)', service_entry_parent('about/staff/yamada', $codes), 'about/staff');

    // 結果（途中の階層が無ければ、最も近い祖先）
    test_equals('parent code (nearest ancestor)', service_entry_parent('about/history/2026', $codes), 'about');

    // 結果（祖先が無ければ親は無い）
    test_equals('parent code (no ancestor)', service_entry_parent('news/2026', $codes), null);
    test_equals('parent code (no slash)', service_entry_parent('about', $codes), null);

    // 結果（大文字と小文字は区別する）
    test_equals('parent code (case sensitive)', service_entry_parent('ABOUT/company', $codes), null);
    test_equals('parent code (case sensitive match)', service_entry_parent('About/company', $codes), 'About');

    // 結果（前方が一致するだけのコードは親ではない）
    test_equals('parent code (prefix only)', service_entry_parent('aboutus/company', $codes), null);
}

// ページのコードの一括取得テスト
{
    // データ（ページを2件登録して、1件を削除する）
    foreach (['test_page', 'test_page/deleted'] as $code) {
        model('insert_entries', [
            'values' => test_entry_values([
                'type_id' => 2,
                'code'    => $code,
            ]),
        ]);
    }
    model('delete_entries', [
        'where' => 'code = ' . db_escape('test_page/deleted'),
    ]);

    // 確認
    $codes = service_entry_page_codes();

    // 結果（ページだけを取得し、削除済みは含まない）
    test_equals('page codes', in_array('test_page', $codes, true), true);
    test_equals('page codes (other type)', in_array('pub_all', $codes, true), false);
    test_equals('page codes (deleted)', in_array('test_page/deleted', $codes, true), false);
}

// 親ページの階層順の取得テスト
{
    // データ（test_page/none は登録しない）
    foreach (['test_page/child' => '子', 'test_page/none/grand' => '離れた孫', 'test_page/child/grand' => '孫'] as $code => $title) {
        model('insert_entries', [
            'values' => test_entry_values([
                'type_id' => 2,
                'code'    => $code,
                'title'   => $title,
            ]),
        ]);
    }

    // 結果（一覧のトップに近い順）
    $parents = service_entry_page_parents('test_page/child/grand');

    test_equals('page parents', array_column($parents, 'code'), ['test_page', 'test_page/child', 'test_page/child/grand']);
    test_equals('page parents title', $parents[1]['title'], '子');

    // 結果（途中の階層が無ければ飛ばす）
    $parents = service_entry_page_parents('test_page/none/grand');

    test_equals('page parents (nearest ancestor)', array_column($parents, 'code'), ['test_page', 'test_page/none/grand']);

    // 結果（親が無い）
    test_equals('page parents (null)', service_entry_page_parents(null), []);
}

// ページ一覧のURLの作成テスト
{
    test_equals('page list url', service_entry_page_list('ok=post', null), '/admin/page?ok=post');
    test_equals('page list url (parent)', service_entry_page_list('ok=post', 'about/staff'), '/admin/page?ok=post&parent=about%2Fstaff');
}

// 公開側の詳細ページのURLの取得テスト
{
    // 結果（ページは /page/<コード>、それ以外は /<型コード>/detail/<コード>）
    test_equals('entry url (entry)', service_entry_url(['type_code' => 'entry', 'code' => 'hello']), '/entry/detail/hello');
    test_equals('entry url (page)', service_entry_url(['type_code' => 'page', 'code' => 'about/staff']), '/page/about/staff');
    test_equals('entry url (plugin type)', service_entry_url(['type_code' => 'gallery', 'code' => 'work1']), '/gallery/detail/work1');
}

// 公開側のエントリー一覧のURLの作成テスト
{
    // 結果（1ページ目は page/ を付けない。カテゴリーと年月の両方を渡したらカテゴリーを使う）
    test_equals('list url', service_entry_list_url(), '/entry/');
    test_equals('list url (page)', service_entry_list_url(null, null, 2), '/entry/page/2/');
    test_equals('list url (category tree)', service_entry_list_url('news/tech', null, 2), '/entry/category/news/tech/page/2/');
    test_equals('list url (category)', service_entry_list_url('news'), '/entry/category/news/');
    test_equals('list url (category page)', service_entry_list_url('news', null, 3), '/entry/category/news/page/3/');
    test_equals('list url (archive)', service_entry_list_url(null, '2026-10'), '/entry/archive/2026-10/');
    test_equals('list url (archive page 1)', service_entry_list_url(null, '2026-10', 1), '/entry/archive/2026-10/');
    test_equals('list url (both)', service_entry_list_url('news', '2026-10'), '/entry/category/news/');
    test_equals('list url (tag)', service_entry_list_url(null, null, 1, 'php'), '/entry/tag/php/');
    test_equals('list url (tag page)', service_entry_list_url(null, null, 2, 'php'), '/entry/tag/php/page/2/');
    test_equals('list url (category and tag)', service_entry_list_url('news', null, 1, 'php'), '/entry/category/news/');
}

// 公開側のカテゴリーとタグのリンク先のテスト
{
    $set_entry = [
        'type_code'     => 'entry',
        'category_sets' => [
            ['category_code' => 'news', 'category_name' => 'ニュース'],
        ],
        'tag_sets'      => [
            ['tag_code' => 'php', 'tag_name' => 'PHP'],
        ],
    ];

    // 結果（エントリーはエントリーの一覧、ほかの型は検索）
    test_equals('set urls (entry category)', service_entry_set_urls($set_entry)['category_sets'][0]['url'], '/entry/category/news/');
    test_equals('set urls (entry tag)', service_entry_set_urls($set_entry)['tag_sets'][0]['url'], '/entry/tag/php/');
    test_equals('set urls (page category)', service_entry_set_urls(['type_code' => 'page'] + $set_entry)['category_sets'][0]['url'], '/search?categories[]=news');
    test_equals('set urls (page tag)', service_entry_set_urls(['type_code' => 'page'] + $set_entry)['tag_sets'][0]['url'], '/search?tags[]=php');
    test_equals('set urls (none)', service_entry_set_urls(['type_code' => 'entry', 'category_sets' => [], 'tag_sets' => []]), ['type_code' => 'entry', 'category_sets' => [], 'tag_sets' => []]);
}

// 公開側のエントリー一覧のパスの解析テスト
{
    // 結果（末尾のスラッシュの有無に関係なく解析する）
    test_equals('list parse (empty)', service_entry_list_parse([]), ['category' => null, 'archive' => null, 'tag' => null, 'page' => 1]);
    test_equals('list parse (slash)', service_entry_list_parse(['']), ['category' => null, 'archive' => null, 'tag' => null, 'page' => 1]);
    test_equals('list parse (page)', service_entry_list_parse(['page', '2', '']), ['category' => null, 'archive' => null, 'tag' => null, 'page' => 2]);
    test_equals('list parse (category)', service_entry_list_parse(['category', 'news', '']), ['category' => 'news', 'archive' => null, 'tag' => null, 'page' => 1]);
    test_equals('list parse (category page)', service_entry_list_parse(['category', 'news', 'page', '3']), ['category' => 'news', 'archive' => null, 'tag' => null, 'page' => 3]);
    test_equals('list parse (archive)', service_entry_list_parse(['archive', '2026-10', '']), ['category' => null, 'archive' => '2026-10', 'tag' => null, 'page' => 1]);
    test_equals('list parse (tag)', service_entry_list_parse(['tag', 'php', 'page', '2', '']), ['category' => null, 'archive' => null, 'tag' => 'php', 'page' => 2]);
    test_equals('list parse (tag only)', service_entry_list_parse(['tag', '']), null);
    // カテゴリーのコードは / で階層にできるので、category の後ろは page の手前までがコードになる（tag・archive もコードの一部）
    test_equals('list parse (category and tag)', service_entry_list_parse(['category', 'news', 'tag', 'php']), ['category' => 'news/tag/php', 'archive' => null, 'tag' => null, 'page' => 1]);
    test_equals('list parse (category tree)', service_entry_list_parse(['category', 'news', 'tech', 'ai', '']), ['category' => 'news/tech/ai', 'archive' => null, 'tag' => null, 'page' => 1]);
    test_equals('list parse (category tree page)', service_entry_list_parse(['category', 'news', 'tech', 'page', '2', '']), ['category' => 'news/tech', 'archive' => null, 'tag' => null, 'page' => 2]);

    // 結果（形が正しくなければ null）
    test_equals('list parse (unknown)', service_entry_list_parse(['foo']), null);
    test_equals('list parse (category only)', service_entry_list_parse(['category', '']), null);
    test_equals('list parse (archive format)', service_entry_list_parse(['archive', '2026-1']), null);
    test_equals('list parse (page zero)', service_entry_list_parse(['page', '0']), null);
    test_equals('list parse (page string)', service_entry_list_parse(['page', 'abc']), null);
    test_equals('list parse (category page only)', service_entry_list_parse(['category', 'page', '2']), null);
    test_equals('list parse (category tree page string)', service_entry_list_parse(['category', 'news', 'tech', 'page', 'abc']), null);
    test_equals('list parse (page first)', service_entry_list_parse(['page', '2', 'category', 'news']), null);
    test_equals('list parse (extra)', service_entry_list_parse(['category', 'news', 'page', '2', 'foo']), null);
}

// 公開側のエントリー一覧の絞り込み条件の変換テスト
{
    // データ（エントリーとページのカテゴリー）
    foreach ([1 => 'test_list_entry', 2 => 'test_list_page'] as $type_id => $code) {
        model('insert_categories', [
            'values' => [
                'type_id' => $type_id,
                'code'    => $code,
                'name'    => 'テスト',
                'sort'    => 1,
            ],
        ]);
    }
    $list_categories = array_column(model('select_categories', [
        'where' => 'code LIKE ' . db_escape('test_list_%'),
    ]), 'id', 'code');

    // 結果（カテゴリー1つ・年月・ページはパスで表せる。カテゴリーはコードにする）
    test_equals('list filter (empty)', service_entry_list_filter([]), ['category' => null, 'archive' => null, 'tag' => null, 'page' => 1]);
    test_equals('list filter (page)', service_entry_list_filter(['page' => '2']), ['category' => null, 'archive' => null, 'tag' => null, 'page' => 2]);
    test_equals('list filter (page int)', service_entry_list_filter(['page' => 2]), ['category' => null, 'archive' => null, 'tag' => null, 'page' => 2]);
    test_equals('list filter (category)', service_entry_list_filter(['category_sets' => [$list_categories['test_list_entry']], 'page' => '3']), ['category' => 'test_list_entry', 'archive' => null, 'tag' => null, 'page' => 3]);
    test_equals('list filter (archive)', service_entry_list_filter(['archive' => '2026-10']), ['category' => null, 'archive' => '2026-10', 'tag' => null, 'page' => 1]);
    test_equals('list filter (empty values)', service_entry_list_filter(['category_sets' => [], 'archive' => '', 'keyword' => '']), ['category' => null, 'archive' => null, 'tag' => null, 'page' => 1]);
    test_equals('list filter (other key)', service_entry_list_filter(['test' => 'start', 'archive' => '2026-10']), ['category' => null, 'archive' => '2026-10', 'tag' => null, 'page' => 1]);

    // 結果（パスで表せない絞り込みは null）
    test_equals('list filter (categories)', service_entry_list_filter(['category_sets' => [$list_categories['test_list_entry'], $list_categories['test_list_entry']]]), null);
    test_equals('list filter (category and archive)', service_entry_list_filter(['category_sets' => [$list_categories['test_list_entry']], 'archive' => '2026-10']), null);
    test_equals('list filter (category of other type)', service_entry_list_filter(['category_sets' => [$list_categories['test_list_page']]]), null);
    test_equals('list filter (category not found)', service_entry_list_filter(['category_sets' => [0]]), null);
    test_equals('list filter (category string)', service_entry_list_filter(['category_sets' => 'abc']), null);
    test_equals('list filter (category array)', service_entry_list_filter(['category_sets' => [['1']]]), null);
    test_equals('list filter (archive format)', service_entry_list_filter(['archive' => '2026-1']), null);
    test_equals('list filter (archive array)', service_entry_list_filter(['archive' => ['2026-10']]), null);
    test_equals('list filter (page zero)', service_entry_list_filter(['page' => '0']), null);
    test_equals('list filter (page string)', service_entry_list_filter(['page' => 'abc']), null);
    test_equals('list filter (keyword)', service_entry_list_filter(['keyword' => 'a']), null);
    test_equals('list filter (title)', service_entry_list_filter(['title' => 'a', 'page' => '2']), null);
    test_equals('list filter (field_sets)', service_entry_list_filter(['field_sets' => ['1']]), null);
    test_equals('list filter (datetime_begin)', service_entry_list_filter(['datetime_begin' => '2026-11-01', 'page' => '2']), null);

    // データ（タグ）
    model('insert_tags', [
        'values' => [
            'code' => 'test_list_tag',
            'name' => '一覧のタグ',
            'sort' => 1,
        ],
    ]);
    $list_tag = intval(db_last_insert_id());

    // 結果（タグ1つはパスで表せる。タグはコードにする）
    test_equals('list filter (tag)', service_entry_list_filter(['tag_sets' => [$list_tag], 'page' => '2']), ['category' => null, 'archive' => null, 'tag' => 'test_list_tag', 'page' => 2]);

    // 結果（タグを2つ、ほかの絞り込みとの組み合わせ、無いタグは null）
    test_equals('list filter (tags)', service_entry_list_filter(['tag_sets' => [$list_tag, $list_tag]]), null);
    test_equals('list filter (tag and archive)', service_entry_list_filter(['tag_sets' => [$list_tag], 'archive' => '2026-10']), null);
    test_equals('list filter (tag and category)', service_entry_list_filter(['tag_sets' => [$list_tag], 'category_sets' => [$list_categories['test_list_entry']]]), null);
    test_equals('list filter (tag not found)', service_entry_list_filter(['tag_sets' => [0]]), null);
    test_equals('list filter (tag string)', service_entry_list_filter(['tag_sets' => 'abc']), null);
}

// パスワード認証テスト
{
    // データ
    $entry_passwords = $_SESSION['entry_passwords'] ?? null;
    unset($_SESSION['entry_passwords']);

    $test_entry = [
        'id'       => $entry_ids['pub_password'],
        'password' => 'abcd',
    ];

    // 結果（誤ったパスワードでは認証されず、セッションにも記録されないこと）
    test_equals('entry password (wrong)', service_entry_password($test_entry, 'abcde'), false);
    test_equals('entry password (wrong session)', isset($_SESSION['entry_passwords'][$entry_ids['pub_password']]), false);
    test_equals('entry password (empty)', service_entry_password($test_entry, ''), false);

    // 結果（正しいパスワードで認証され、セッションに記録されること）
    test_equals('entry password (correct)', service_entry_password($test_entry, 'abcd'), true);
    test_equals('entry password (correct session)', $_SESSION['entry_passwords'][$entry_ids['pub_password']], true);

    // セッションを元に戻す
    if ($entry_passwords === null) {
        unset($_SESSION['entry_passwords']);
    } else {
        $_SESSION['entry_passwords'] = $entry_passwords;
    }
}

// アップロードされたファイルの一時ファイルテスト
{
    // データ（一時ファイルの置き場所をテスト用のディレクトリに向け、アップロードされたファイルの代わりを置く）
    service_storage_init();

    $temp_target  = $GLOBALS['config']['file_target']['temp'];
    $session_file = $_SESSION['file'] ?? null;

    $GLOBALS['config']['file_target']['temp'] = $GLOBALS['config']['file_target']['temp'] . 'test_entry_file/';

    directory_rmdir($GLOBALS['config']['file_target']['temp']);
    directory_mkdir($GLOBALS['config']['file_target']['temp']);
    file_put_contents($GLOBALS['config']['file_target']['temp'] . 'upload.tmp', '画像のつもりのデータ');

    // 確認（保存）
    $file = service_entry_file_upload('写真.jpg', $GLOBALS['config']['file_target']['temp'] . 'upload.tmp');

    // 結果（名前と一時ファイルの場所だけを返し、内容は一時ファイルに入ること）
    test_equals('entry file upload name', $file['name'], '写真.jpg');
    test_array_not_haskey('entry file upload data', $file, 'data');
    test_regexp('entry file upload temp', $file['temp'], '^' . preg_quote($GLOBALS['config']['file_target']['temp'], '/') . '.*_entry_[0-9a-f]{32}$');
    test_equals('entry file upload content', file_get_contents($file['temp']), '画像のつもりのデータ');

    // 結果（内容の取得。一時ファイルが無ければ null、以前の形なら data を返すこと）
    test_equals('entry file data', service_entry_file_data($file), '画像のつもりのデータ');
    test_equals('entry file data (no temp file)', service_entry_file_data(['name' => 'a.jpg', 'temp' => $GLOBALS['config']['file_target']['temp'] . 'nothing']), null);
    test_equals('entry file data (data)', service_entry_file_data(['name' => 'a.jpg', 'data' => '内容']), '内容');

    // 確認（破棄。一括アップロードと単体のアップロードの一時ファイルが両方消えること）
    $file2 = service_entry_file_upload('b.jpg', $GLOBALS['config']['file_target']['temp'] . 'upload.tmp');

    $_SESSION['file'] = [
        'entry' => [
            'pictures'  => [$file],
            'thumbnail' => $file2,
        ],
    ];

    service_entry_file_clear();

    // 結果
    test_equals('entry file clear session', isset($_SESSION['file']), false);
    test_equals('entry file clear temp (pictures)', is_file($file['temp']), false);
    test_equals('entry file clear temp (thumbnail)', is_file($file2['temp']), false);

    // 確認（画像としてアップロードしても、画像として開けないデータならサムネイルは作らず、そのまま保存すること）
    $file3 = service_entry_file_upload('写真.jpg', $GLOBALS['config']['file_target']['temp'] . 'upload.tmp', true);

    // 結果
    test_array_not_haskey('entry file upload image (broken) thumbnail', $file3, 'temp_thumbnail');
    test_equals('entry file upload image (broken) content', file_get_contents($file3['temp']), '画像のつもりのデータ');

    if (!function_exists('imagecreatetruecolor') || !function_exists('imagecopyresampled') || !function_exists('imagecreatefrompng') || !function_exists('imagepng')) {
        test_skip('entry file upload image', 'GDが有効ではありません。');
    } else {
        // データ（設定より大きい画像）
        $resize_width  = $GLOBALS['config']['resize_width'];
        $resize_height = $GLOBALS['config']['resize_height'];

        $GLOBALS['config']['resize_width']  = 600;
        $GLOBALS['config']['resize_height'] = 600;

        imagepng(imagecreatetruecolor(1200, 900), $GLOBALS['config']['file_target']['temp'] . 'upload_image.tmp');
        copy($GLOBALS['config']['file_target']['temp'] . 'upload_image.tmp', $GLOBALS['config']['file_target']['temp'] . 'upload_file.tmp');

        // 確認（画像としてアップロード）
        $file4 = service_entry_file_upload('photo.png', $GLOBALS['config']['file_target']['temp'] . 'upload_image.tmp', true);

        // 結果（設定の大きさに縮小され、サムネイルの一時ファイルも作られること）
        $size           = getimagesize($file4['temp']);
        $thumbnail_size = getimagesize($file4['temp_thumbnail']);

        test_equals('entry file upload image temp_thumbnail', $file4['temp_thumbnail'], $file4['temp'] . '_thumbnail');
        test_equals('entry file upload image size', [$size[0], $size[1]], [600, 450]);
        test_equals('entry file upload image thumbnail size', [$thumbnail_size[0], $thumbnail_size[1]], [$GLOBALS['config']['thumbnail_width'], intval($GLOBALS['config']['thumbnail_width'] * 3 / 4)]);

        // 確認（ファイルとしてアップロード）
        $file5 = service_entry_file_upload('photo.png', $GLOBALS['config']['file_target']['temp'] . 'upload_file.tmp');

        // 結果（縮小されず、サムネイルも作られないこと）
        $size = getimagesize($file5['temp']);

        test_equals('entry file upload file size', [$size[0], $size[1]], [1200, 900]);
        test_array_not_haskey('entry file upload file thumbnail', $file5, 'temp_thumbnail');

        // 確認（破棄）
        $_SESSION['file'] = [
            'entry' => [
                'pictures'  => [$file4],
                'thumbnail' => $file5,
            ],
        ];

        service_entry_file_clear();

        // 結果（サムネイルの一時ファイルも消えること）
        test_equals('entry file clear temp (image)', is_file($file4['temp']), false);
        test_equals('entry file clear temp (image thumbnail)', is_file($file4['temp_thumbnail']), false);

        $GLOBALS['config']['resize_width']  = $resize_width;
        $GLOBALS['config']['resize_height'] = $resize_height;
    }

    // 設定とセッションを元に戻す
    directory_rmdir($GLOBALS['config']['file_target']['temp']);

    $GLOBALS['config']['file_target']['temp'] = $temp_target;

    if ($session_file !== null) {
        $_SESSION['file'] = $session_file;
    }
}

// アップロードされたファイルを保存するときの名前のテスト
{
    // 結果（拡張子より前だけを rawurlencode() し、拡張子が無ければ null）
    test_equals('file name ascii', service_entry_file_name('photo.jpg'), 'photo.jpg');
    test_equals('file name japanese', service_entry_file_name('写真 1.png'), '%E5%86%99%E7%9C%9F%201.png');
    test_equals('file name dots', service_entry_file_name('a.b.JPG'), 'a.b.JPG');
    test_equals('file name no extension', service_entry_file_name('photo'), null);
}

// タグの登録・更新テスト（サービスがオプションを受け渡すこと）
{
    // データ
    model('insert_tags', [
        'values' => [
            'code' => 'service_tag1',
            'name' => 'サービスのタグ1',
            'sort' => 1,
        ],
    ]);
    $service_tag1 = intval(db_last_insert_id());
    model('insert_tags', [
        'values' => [
            'code' => 'service_tag2',
            'name' => 'サービスのタグ2',
            'sort' => 2,
        ],
    ]);
    $service_tag2 = intval(db_last_insert_id());

    // 登録
    service_entry_insert([
        'values' => test_entry_values([
            'code' => 'service_tag_entry',
        ]),
    ], [
        'tag_sets' => [$service_tag1, $service_tag2],
    ]);
    $service_tag_entry = service_entry_inserted_id(1, 'service_tag_entry');

    $tag_sets = model('select_tag_sets', [
        'where' => 'entry_id = ' . intval($service_tag_entry),
    ]);
    test_equals('service insert tag_sets', count($tag_sets), 2);

    // 更新（渡したタグで置き換える）
    service_entry_update([
        'set'   => [
            'title' => 'タグを変えた',
        ],
        'where' => 'id = ' . intval($service_tag_entry),
    ], [
        'id'       => $service_tag_entry,
        'tag_sets' => [$service_tag2],
    ]);

    $tag_sets = model('select_tag_sets', [
        'where' => 'entry_id = ' . intval($service_tag_entry),
    ]);
    test_equals('service update tag_sets', array_map('intval', array_column($tag_sets, 'tag_id')), [$service_tag2]);

    // 更新（渡さなければ、今のタグを残す）
    service_entry_update([
        'set'   => [
            'title' => 'タグはそのまま',
        ],
        'where' => 'id = ' . intval($service_tag_entry),
    ], [
        'id' => $service_tag_entry,
    ]);

    $tag_sets = model('select_tag_sets', [
        'where' => 'entry_id = ' . intval($service_tag_entry),
    ]);
    test_equals('service update tag_sets (not given)', count($tag_sets), 1);
}

// 選んでいるIDの一覧のテスト
{
    // 結果（送信した値は文字列に、ひも付けの行はキーの値を取り出す。配列・キーの無い行は使わない）
    test_equals('set ids (values)', service_entry_set_ids(['1', 2], 'tag_id'), ['1', '2']);
    test_equals('set ids (rows)', service_entry_set_ids([['tag_id' => 3, 'tag_name' => 'a'], ['tag_id' => '4']], 'tag_id'), ['3', '4']);
    test_equals('set ids (invalid)', service_entry_set_ids([['other' => 1], null], 'tag_id'), []);
    test_equals('set ids (not array)', service_entry_set_ids(null, 'tag_id'), []);
}

// 入力画面の確認に表示する内容のテスト
{
    // データ（ブラウザから流したときの、本物のアップロードを退避する）
    $session_file = $_SESSION['file'] ?? null;
    unset($_SESSION['file']);

    $preview_type  = ['id' => 1, 'code' => 'entry'];
    $preview_entry = [
        'id'             => '',
        'type_id'        => 1,
        'code'           => 'preview_code',
        'title'          => 'タイトル',
        'category_sets'  => ['2'],
        'attribute_sets' => ['1', '3'],
        'picture_files'  => [],
    ];
    $preview_categories = [
        ['id' => 1, 'name' => 'カテゴリー1'],
        ['id' => 2, 'name' => 'カテゴリー2'],
    ];
    $preview_attributes = [
        ['id' => 1, 'name' => '属性1'],
        ['id' => 2, 'name' => '属性2'],
        ['id' => 3, 'name' => '属性3'],
    ];
    $preview_fields = [
        ['id' => 98, 'kind' => 'text',  'name' => '一行'],
        ['id' => 99, 'kind' => 'image', 'name' => '画像'],
        ['id' => 97, 'kind' => 'file',  'name' => 'ファイル'],
    ];
    $preview_url = MAIN_FILE . '/admin/file?_type=image&size=thumbnail';

    // 確認（新規登録）
    $preview = service_entry_preview($preview_entry, $preview_type, $preview_fields, $preview_categories, $preview_attributes);

    // 結果（選んだものの名前、公開側のURL、問題が無ければ警告なし。ファイルは何も無い）
    test_equals('preview categories', $preview['categories'], ['カテゴリー2']);
    test_equals('preview attributes', $preview['attributes'], ['属性1', '属性3']);
    test_equals('preview url', $preview['url'], '/entry/detail/preview_code');
    test_equals('preview url page', service_entry_preview($preview_entry, ['id' => 2, 'code' => 'page'], [], [], [])['url'], '/page/preview_code');
    test_equals('preview warnings none', $preview['warnings'], []);
    test_equals('preview pictures none', $preview['pictures'], []);
    test_equals('preview thumbnail none', $preview['thumbnail'], null);
    test_equals('preview files none', $preview['files'], []);
    test_equals('preview tags none', $preview['tags'], []);

    // 確認（タグ。送信した値でも、保存済みのひも付けの行でも、選んだものの名前をタグの並び順で返す）
    $preview_tags = [
        ['id' => 5, 'name' => 'タグ5'],
        ['id' => 4, 'name' => 'タグ4'],
        ['id' => 6, 'name' => 'タグ6'],
    ];
    test_equals('preview tags', service_entry_preview(['tag_sets' => ['4', '5']] + $preview_entry, $preview_type, [], [], [], $preview_tags)['tags'], ['タグ5', 'タグ4']);
    test_equals('preview tags (rows)', service_entry_preview(['tag_sets' => [['tag_id' => 6, 'tag_name' => 'タグ6']]] + $preview_entry, $preview_type, [], [], [], $preview_tags)['tags'], ['タグ6']);

    // 結果（登録できない内容なら、検証の警告を返す）
    $preview = service_entry_preview(['title' => ''] + $preview_entry, $preview_type, [], [], []);

    test_equals('preview warnings', array_keys($preview['warnings']), ['title']);

    // 確認（編集。登録済みの画像 a.jpg・b.jpg とサムネイルがあり、画像1枚・フィールドの画像とファイルをアップロードした）
    $_SESSION['file'] = [
        'entry' => [
            'pictures' => [
                0 => ['name' => 'new.jpg', 'temp' => 'dummy'],
                1 => ['name' => '写真 1.jpg', 'temp' => 'dummy'],
            ],
        ],
        'field' => [
            'field_' . $entry_ids['pub_all'] . '_99' => ['name' => 'f.png', 'temp' => 'dummy'],
            'field_' . $entry_ids['pub_all'] . '_97' => ['name' => '資料.pdf', 'temp' => 'dummy'],
        ],
    ];

    $preview = service_entry_preview([
        'id'            => (string)$entry_ids['pub_all'],
        'code'          => 'pub_all',
        'picture_files' => ['b.jpg', 'new.jpg', '%E5%86%99%E7%9C%9F%201.jpg', '写真 1.jpg', 'missing.jpg'],
    ] + $preview_entry, $preview_type, $preview_fields, [], []);

    // 結果（並べた順。登録済みのものは id 付き、アップロードしたものは id 無しで、どちらにも無いもの（保存するときの名前でないものも）は出さない）
    test_equals('preview pictures', $preview['pictures'], [
        $preview_url . '&target=entry&key=pictures&format=image&index=1&id=' . $entry_ids['pub_all'],
        $preview_url . '&target=entry&key=pictures&format=image&index=0',
        $preview_url . '&target=entry&key=pictures&format=image&index=1',
    ]);
    test_equals('preview thumbnail stored', $preview['thumbnail'], $preview_url . '&target=entry&key=thumbnail&format=image&id=' . $entry_ids['pub_all']);
    test_equals('preview field image', $preview['files'][99], [
        'name' => 'f.png',
        'url'  => $preview_url . '&target=field&key=field_' . $entry_ids['pub_all'] . '_99&format=image',
    ]);
    test_equals('preview field file', $preview['files'][97], [
        'name' => '資料.pdf',
        'url'  => null,
    ]);
    test_array_not_haskey('preview field text', $preview['files'], 98);

    // 確認（サムネイルを削除した・アップロードし直した）
    $_SESSION['file']['entry']['thumbnail'] = ['delete' => true];

    test_equals('preview thumbnail delete', service_entry_preview(['id' => (string)$entry_ids['pub_all'], 'code' => 'pub_all'] + $preview_entry, $preview_type, [], [], [])['thumbnail'], null);

    $_SESSION['file']['entry']['thumbnail'] = ['name' => 'thumb2.jpg', 'temp' => 'dummy'];

    test_equals('preview thumbnail upload', service_entry_preview(['id' => (string)$entry_ids['pub_all'], 'code' => 'pub_all'] + $preview_entry, $preview_type, [], [], [])['thumbnail'], $preview_url . '&target=entry&key=thumbnail&format=image');

    // セッションを元に戻す
    unset($_SESSION['file']);
    if ($session_file !== null) {
        $_SESSION['file'] = $session_file;
    }
}

// 一括削除の対象のテスト（型ごとに分けて控える）
{
    // データ（ブラウザから流したときの、本物の選択を退避する）
    $session_bulk = $_SESSION['bulk'] ?? null;
    unset($_SESSION['bulk']);

    // 確認（1件ずつ選ぶ。ページの一覧からエントリーのIDを送っても、ページとして控えるだけ）
    service_entry_bulk_select('entry', ['id' => $entry_ids['pub_none'], 'checked' => '1']);
    service_entry_bulk_select('page', ['id' => $entry_ids['pub_page'], 'checked' => '1']);
    service_entry_bulk_select('page', ['id' => $entry_ids['pub_user'], 'checked' => '1']);

    // 結果
    test_equals('bulk select entry', array_keys($_SESSION['bulk']['entries']['entry']), [$entry_ids['pub_none']]);
    test_equals('bulk select page', array_keys($_SESSION['bulk']['entries']['page']), [$entry_ids['pub_page'], $entry_ids['pub_user']]);

    // 結果（確認画面に出すのは、その型のものだけ）
    test_equals('bulk entries entry', array_column(service_entry_bulk_entries('entry'), 'code'), ['pub_none']);
    test_equals('bulk entries page', array_column(service_entry_bulk_entries('page'), 'code'), ['pub_page']);
    test_equals('bulk entries none', service_entry_bulk_entries('gallery'), []);

    // 確認（選択を外す・一括選択・不正な値）
    service_entry_bulk_select('page', ['id' => $entry_ids['pub_user'], 'checked' => '0']);
    service_entry_bulk_select('entry', ['list' => [$entry_ids['pub_all'] => '1', $entry_ids['pub_none'] => '0', 'abc' => '1']]);
    service_entry_bulk_select('entry', ['list' => 'not array']);

    // 結果
    test_equals('bulk unselect', array_keys($_SESSION['bulk']['entries']['page']), [$entry_ids['pub_page']]);
    test_equals('bulk select list', array_keys($_SESSION['bulk']['entries']['entry']), [$entry_ids['pub_all']]);

    // 確認（消すのは、その型の選択だけ）
    $_SESSION['bulk']['comments'] = [1 => true];
    service_entry_bulk_clear('entry');

    // 結果
    test_equals('bulk clear entry', $_SESSION['bulk']['entries']['entry'], []);
    test_equals('bulk clear keeps page', array_keys($_SESSION['bulk']['entries']['page']), [$entry_ids['pub_page']]);
    test_equals('bulk clear keeps comment', $_SESSION['bulk']['comments'], [1 => true]);

    // セッションを元に戻す
    unset($_SESSION['bulk']);
    if ($session_bulk !== null) {
        $_SESSION['bulk'] = $session_bulk;
    }
}

// ファイルの保存・削除のテスト用に、保存先をテスト用のディレクトリに変える
$file_targets = [
    'entry' => $GLOBALS['config']['file_target']['entry'],
    'field' => $GLOBALS['config']['file_target']['field'],
];
$file_directory = $GLOBALS['config']['file_target']['temp'] . 'test_service_entry/';

directory_rmdir($file_directory);

$GLOBALS['config']['file_target']['entry'] = $file_directory . 'entries/';
$GLOBALS['config']['file_target']['field'] = $file_directory . 'fields/';

// ファイルのテスト用のフィールドを登録
model('insert_fields', [
    'values' => [
        'type_id' => 1,
        'code'    => 'test_file_field',
        'name'    => 'テスト画像',
        'kind'    => 'image',
        'sort'    => 2,
    ],
]);
$fields = model('select_fields', [
    'where' => 'fields.code = ' . db_escape('test_file_field'),
]);
$file_field_id = intval($fields[0]['id']);

// 登録と同時のファイルの保存テスト
{
    // データ（登録の前なので、フィールドのキーにエントリーIDは入らない）
    $test_files = [
        'pictures'                   => [
            [
                'name' => 'photo0.jpg',
                'data' => 'photo0のデータ',
            ],
        ],
        'field__' . $file_field_id => [
            'name' => 'field0.jpg',
            'data' => 'field0のデータ',
        ],
    ];

    // 登録
    service_entry_insert([
        'values' => test_entry_values([
            'code'  => 'test_file',
            'title' => 'ファイルのテスト',
        ]),
    ], [
        'files'         => $test_files,
        'picture_files' => ['photo0.jpg'],
    ]);
    $file_id = service_entry_inserted_id(1, 'test_file');

    $file_entry_directory = $GLOBALS['config']['file_target']['entry'] . $file_id . '/';
    $file_field_directory = $GLOBALS['config']['file_target']['field'] . $file_id . '_' . $file_field_id . '/';

    // 結果（登録したエントリーのIDのディレクトリに保存されること）
    test_equals('insert entry file pictures', file_get_contents($file_entry_directory . 'photo0.jpg'), 'photo0のデータ');
    test_equals('insert entry file field', file_get_contents($file_field_directory . 'field0.jpg'), 'field0のデータ');

    $entries = model('select_entries', [
        'select' => 'pictures',
        'where'  => 'id = ' . $file_id,
    ]);

    test_equals('insert entry file pictures (column)', $entries[0]['pictures'], 'photo0.jpg');

    $field_sets = model('select_field_sets', [
        'where' => 'entry_id = ' . $file_id . ' AND field_id = ' . $file_field_id,
    ]);

    test_equals('insert entry file field (field_sets)', $field_sets[0]['text'], 'field0.jpg');

    // 片付け（以降のテストは、画像もフィールドも無い状態から始める）
    test_entry_file_update($file_id, [
        'field_' . $file_id . '_' . $file_field_id => [
            'delete' => true,
        ],
    ], []);
}

// 画像の保存テスト
{
    // データ（3件アップロードし、2件だけを選んだ状態）
    $test_files = [
        'pictures' => [
            [
                'name' => 'photo1.jpg',
                'data' => 'photo1のデータ',
            ],
            [
                'name' => 'photo2.jpg',
                'data' => 'photo2のデータ',
            ],
            [
                'name' => 'photo3.jpg',
                'data' => 'photo3のデータ',
            ],
        ],
    ];

    // 更新
    test_entry_file_update($file_id, $test_files, ['photo1.jpg', 'photo2.jpg']);

    // 結果（選んだ画像だけが保存されること）
    test_equals('set file entries pictures', is_file($file_entry_directory . 'photo1.jpg'), true);
    test_equals('set file entries pictures (data)', file_get_contents($file_entry_directory . 'photo2.jpg'), 'photo2のデータ');
    test_equals('set file entries pictures (not selected)', is_file($file_entry_directory . 'photo3.jpg'), false);

    // 結果（選んだ画像が改行区切りで記録されること）
    $entries = model('select_entries', [
        'select' => 'pictures',
        'where'  => 'id = ' . $file_id,
    ]);

    test_equals('set file entries pictures (column)', $entries[0]['pictures'], "photo1.jpg\nphoto2.jpg");
}

// サムネイルの保存テスト
{
    // データ（日本語のファイル名）
    $test_files = [
        'thumbnail' => [
            'name' => 'サムネイル.png',
            'data' => 'サムネイルのデータ',
        ],
    ];

    // 更新
    test_entry_file_update($file_id, $test_files, ['photo1.jpg', 'photo2.jpg']);

    // 結果（ファイル名はURLエンコードされること）
    test_equals('set file entries thumbnail', is_file($file_entry_directory . rawurlencode('サムネイル') . '.png'), true);

    $entries = model('select_entries', [
        'select' => 'thumbnail',
        'where'  => 'id = ' . $file_id,
    ]);

    test_equals('set file entries thumbnail (column)', $entries[0]['thumbnail'], rawurlencode('サムネイル') . '.png');

    // 結果（画像はそのまま残ること）
    test_equals('set file entries thumbnail (pictures)', is_file($file_entry_directory . 'photo1.jpg'), true);
}

// 一時ファイルからの保存テスト
{
    // データ（アップロードされたファイルは一時ファイルに入っていて、セッションには名前と場所だけがある）
    directory_mkdir($file_directory . 'temps/');
    file_put_contents($file_directory . 'temps/upload4', 'photo4のデータ');
    file_put_contents($file_directory . 'temps/upload4_thumbnail', 'photo4のサムネイル');

    $test_files = [
        'pictures' => [
            [
                'name'           => 'photo4.jpg',
                'temp'           => $file_directory . 'temps/upload4',
                'temp_thumbnail' => $file_directory . 'temps/upload4_thumbnail',
            ],
        ],
    ];

    // 更新
    test_entry_file_update($file_id, $test_files, ['photo1.jpg', 'photo2.jpg', 'photo4.jpg']);

    // 結果（一時ファイルの内容で保存され、一時ファイルは残ること。消すのは登録の後の service_entry_file_clear()）
    test_equals('set file entries pictures (temp)', file_get_contents($file_entry_directory . 'photo4.jpg'), 'photo4のデータ');
    test_equals('set file entries pictures (temp kept)', is_file($file_directory . 'temps/upload4'), true);

    // 結果（サムネイルの一時ファイルは、同じディレクトリの thumbnails の中に複製されること）
    test_equals('set file entries pictures (thumbnail key)', app_file_thumbnail($file_entry_directory . 'photo4.jpg'), $file_entry_directory . 'thumbnails/photo4.jpg');
    test_equals('set file entries pictures (thumbnail)', file_get_contents($file_entry_directory . 'thumbnails/photo4.jpg'), 'photo4のサムネイル');
    test_equals('set file entries pictures (thumbnail kept)', is_file($file_directory . 'temps/upload4_thumbnail'), true);

    // データ（同じ名前の画像を、サムネイル無しでアップロードし直す）
    file_put_contents($file_directory . 'temps/upload5', 'photo4の新しいデータ');

    $test_files = [
        'pictures' => [
            [
                'name' => 'photo4.jpg',
                'temp' => $file_directory . 'temps/upload5',
            ],
        ],
    ];

    // 更新
    test_entry_file_update($file_id, $test_files, ['photo1.jpg', 'photo2.jpg', 'photo4.jpg']);

    // 結果（前の画像のサムネイルが残らないこと）
    test_equals('set file entries pictures (replaced)', file_get_contents($file_entry_directory . 'photo4.jpg'), 'photo4の新しいデータ');
    test_equals('set file entries pictures (stale thumbnail removed)', is_file($file_entry_directory . 'thumbnails/photo4.jpg'), false);

    // データ（次の削除のテストのために、サムネイル付きで保存し直す）
    $test_files = [
        'pictures' => [
            [
                'name'           => 'photo4.jpg',
                'temp'           => $file_directory . 'temps/upload4',
                'temp_thumbnail' => $file_directory . 'temps/upload4_thumbnail',
            ],
        ],
    ];

    test_entry_file_update($file_id, $test_files, ['photo1.jpg', 'photo2.jpg', 'photo4.jpg']);
}

// 画像の削除テスト
{
    // データ（アップロードはせず、選んだ画像から photo2.jpg を外した状態）
    $test_files = [
        'thumbnail' => [],
    ];

    // 更新
    test_entry_file_update($file_id, $test_files, ['photo1.jpg']);

    // 結果（選ばれなくなった画像が削除されること）
    test_equals('set file entries pictures (removed)', is_file($file_entry_directory . 'photo2.jpg'), false);
    test_equals('set file entries pictures (kept)', is_file($file_entry_directory . 'photo1.jpg'), true);

    // 結果（削除された画像のサムネイルも削除されること）
    test_equals('set file entries pictures (removed photo4)', is_file($file_entry_directory . 'photo4.jpg'), false);
    test_equals('set file entries pictures (removed thumbnail)', is_file($file_entry_directory . 'thumbnails/photo4.jpg'), false);

    $entries = model('select_entries', [
        'select' => 'pictures',
        'where'  => 'id = ' . $file_id,
    ]);

    test_equals('set file entries pictures (removed column)', $entries[0]['pictures'], 'photo1.jpg');
}

// サムネイルの削除テスト
{
    // データ
    $test_files = [
        'thumbnail' => [
            'delete' => true,
        ],
    ];

    // 更新
    test_entry_file_update($file_id, $test_files, ['photo1.jpg']);

    // 結果
    test_equals('set file entries thumbnail (deleted)', is_file($file_entry_directory . rawurlencode('サムネイル') . '.png'), false);

    $entries = model('select_entries', [
        'select' => 'thumbnail',
        'where'  => 'id = ' . $file_id,
    ]);

    test_equals('set file entries thumbnail (deleted column)', $entries[0]['thumbnail'], null);
}

// フィールドの画像の保存テスト
{
    // データ（編集画面からの送信を想定し、キーは field_<エントリーID>_<フィールドID>）
    $test_files = [
        'field_' . $file_id . '_' . $file_field_id => [
            'name' => '写真.jpg',
            'data' => '写真のデータ',
        ],
    ];

    // 更新
    test_entry_file_update($file_id, $test_files, ['photo1.jpg']);

    // 結果（フィールド用のディレクトリに保存されること）
    test_equals('set file entries field', is_file($file_field_directory . rawurlencode('写真') . '.jpg'), true);

    // 結果（ファイル名がひも付けとして登録されること）
    $field_sets = model('select_field_sets', [
        'where' => 'entry_id = ' . $file_id . ' AND field_id = ' . $file_field_id,
    ]);

    test_equals('set file entries field (field_sets)', count($field_sets), 1);
    test_equals('set file entries field (field_sets text)', $field_sets[0]['text'], rawurlencode('写真') . '.jpg');
}

// フィールドの画像の削除テスト
{
    // データ
    $test_files = [
        'field_' . $file_id . '_' . $file_field_id => [
            'delete' => true,
        ],
    ];

    // 更新
    test_entry_file_update($file_id, $test_files, ['photo1.jpg']);

    // 結果（ファイルとひも付けの両方が削除されること）
    test_equals('set file entries field (deleted)', is_file($file_field_directory . rawurlencode('写真') . '.jpg'), false);

    $field_sets = model('select_field_sets', [
        'where' => 'entry_id = ' . $file_id . ' AND field_id = ' . $file_field_id,
    ]);

    test_equals('set file entries field (deleted field_sets)', count($field_sets), 0);
}

// 削除（ファイルごと）テスト
{
    // 削除（既定ではエントリーとフィールドのディレクトリも削除する）
    service_entry_delete([
        'where' => [
            'id = :id',
            [
                'id' => $file_id,
            ],
        ],
    ]);

    // 結果
    test_equals('delete entries (file)', is_dir($file_entry_directory), false);
    test_equals('delete entries (field file)', is_dir($file_field_directory), false);
}

// 削除（ファイルを残す）テスト
{
    // データ
    service_entry_insert([
        'values' => test_entry_values([
            'code' => 'test_file_keep',
        ]),
    ], [
        'files'         => [
            'pictures' => [
                [
                    'name' => 'keep.jpg',
                    'data' => 'keepのデータ',
                ],
            ],
        ],
        'picture_files' => ['keep.jpg'],
    ]);
    $keep_id = service_entry_inserted_id(1, 'test_file_keep');

    // 削除（file を false にすると、ファイルは残す）
    service_entry_delete([
        'where' => 'id = ' . $keep_id,
    ], [
        'file' => false,
    ]);

    // 結果
    test_equals('delete entry (file kept)', is_file($GLOBALS['config']['file_target']['entry'] . $keep_id . '/keep.jpg'), true);
}

// 保存先を元に戻す
directory_rmdir($file_directory);

$GLOBALS['config']['file_target']['entry'] = $file_targets['entry'];
$GLOBALS['config']['file_target']['field'] = $file_targets['field'];

// 型を指定した削除のテスト
{
    // 結果（型のID）
    test_equals('type id entry', service_entry_type_id('entry'), 1);
    test_equals('type id unknown', service_entry_type_id('nothing'), null);

    // 確認（エントリーとして、エントリーとページのIDを渡す。ファイルの削除は行わない）
    service_entry_delete_typed('entry', [$entry_ids['pub_none'], $entry_ids['pub_page']], [
        'file' => false,
    ]);

    // 結果（ページは削除されない）
    $entries = model('select_entries', [
        'select' => 'code',
        'where'  => 'id IN(' . $entry_ids['pub_none'] . ',' . $entry_ids['pub_page'] . ')',
    ]);

    test_equals('delete typed', array_column($entries, 'code'), ['pub_page']);

    // 結果（型が無い・IDが無いときは何もしない）
    test_equals('delete typed unknown type', service_entry_delete_typed('nothing', [$entry_ids['pub_page']]), null);
    test_equals('delete typed no id', service_entry_delete_typed('page', ['abc', 0]), null);
}

// トランザクションを終了
db_rollback();

// 権限と設定を元に戻す
unset($GLOBALS['authority']['power']);
unset($GLOBALS['attributes']);

if ($setting_title === null) {
    unset($GLOBALS['setting']['restricted_password_title']);
} else {
    $GLOBALS['setting']['restricted_password_title'] = $setting_title;
}
if ($setting_text === null) {
    unset($GLOBALS['setting']['restricted_password_text']);
} else {
    $GLOBALS['setting']['restricted_password_text'] = $setting_text;
}

// 既存データ削除
db_query('TRUNCATE TABLE ' . DATABASE_PREFIX . 'entries;');
db_query('TRUNCATE TABLE ' . DATABASE_PREFIX . 'attributes;');
db_query('TRUNCATE TABLE ' . DATABASE_PREFIX . 'attribute_sets;');
db_query('TRUNCATE TABLE ' . DATABASE_PREFIX . 'logs;');
db_query('TRUNCATE TABLE ' . DATABASE_PREFIX . 'tags;');
db_query('TRUNCATE TABLE ' . DATABASE_PREFIX . 'tag_sets;');

// コードカバレッジの記録を終了
if (!isset($_GET['_test'])) {
    $coverages = service_coverage_end();

    service_coverage_output($coverages, [
        'app/services/entry.php',
    ]);
}

/**
 * エントリーの登録内容を作成
 *
 * 指定しなかった項目は、公開中のエントリーの値で補う。
 *
 * @param array $values
 *
 * @return array
 */
function test_entry_values($values)
{
    return array_merge([
        'type_id'      => 1,
        'approved'     => 1,
        'public'       => 'all',
        'public_begin' => '',
        'public_end'   => '',
        'password'     => '',
        'datetime'     => '2026-01-01 10:00:00',
        'code'         => '',
        'title'        => 'タイトル',
        'text'         => '本文',
        'text_type'    => 'html',
        'pictures'     => '',
        'thumbnail'    => '',
        'comment'      => 'closed',
        'sort'         => 1,
    ], $values);
}

/**
 * ファイルを指定してエントリーを更新
 *
 * 管理画面の entry_post.php と同じように、アップロードしたファイルと、選択された画像のファイル名を渡す
 *
 * @param int   $entry_id
 * @param array $files
 * @param array $picture_files
 *
 * @return void
 */
function test_entry_file_update($entry_id, $files, $picture_files)
{
    service_entry_update([
        'set'   => [
            'title' => 'ファイルのテスト',
        ],
        'where' => [
            'id = :id',
            [
                'id' => $entry_id,
            ],
        ],
    ], [
        'id'            => $entry_id,
        'files'         => $files,
        'picture_files' => $picture_files,
    ]);
}
