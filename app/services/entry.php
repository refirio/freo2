<?php

import('app/services/log.php');
import('app/services/storage.php');
import('app/services/image.php');

/**
 * 公開エントリーの取得
 *
 * 型は、コードを1つか、コードの配列で指定する（配列なら、そのどれかの型）
 *
 * @param string|array $type
 * @param array        $queries
 * @param array        $options
 *
 * @return array
 */
function service_entry_select_published($type, $queries, $options = [])
{
    $authority_power = $GLOBALS['authority']['power'] ?? null;
    $attributes      = $GLOBALS['attributes']         ?? null;

    // エントリーの絞り込み
    if (empty($queries['where'])) {
        $where1 = 'TRUE';
        $where2 = [];
    } elseif (!is_array($queries['where'])) {
        $where1 = $queries['where'];
        $where2 = [];
    } else {
        $where1 = $queries['where'][0];
        $where2 = $queries['where'][1];
    }

    if ($authority_power >= 1) {
        // 閲覧者以上: 「非公開」以外のエントリーを表示
        $public = ' AND entries.public != ' . db_escape('none');
    } elseif ($authority_power === 0) {
        // ゲスト: 「全体に公開」のエントリー、もしくは「登録ユーザーに公開」のエントリー、もしくは「指定の属性に公開」で指定の属性を持つエントリーを表示
        $public = ' AND (entries.public = ' . db_escape('all') . ' OR entries.public = ' . db_escape('user') . ' OR (entries.public = ' . db_escape('attribute') . ' AND EXISTS(SELECT 1 FROM ' . DATABASE_PREFIX . 'attribute_sets AS attribute_sets WHERE attribute_sets.entry_id = entries.id AND attribute_sets.attribute_id IN(' . ($attributes ? implode(',', array_map('intval', $attributes)) : 0) . '))) OR entries.public = ' . db_escape('password') . ')';
    } else {
        // ユーザー登録なし: 「全体に公開」のエントリーを表示
        $public = ' AND (entries.public = ' . db_escape('all') . ' OR entries.public = ' . db_escape('password') . ')';
    }

    // 型（配列なら、そのどれか）
    if (is_array($type)) {
        $type_where = empty($type) ? 'FALSE' : 'types.code IN(' . implode(', ', array_map('db_escape', array_values($type))) . ')';
    } else {
        $type_where = 'types.code = ' . db_escape($type);
    }

    // 判定の条件は、値をエスケープして直接書く（プレースホルダーにすると、絞り込みの条件の文字列に入った「:now」なども置き換わるため）
    $now = db_escape(localdate('Y-m-d H:i:s'));

    $where1 = '(' . $where1 . ') AND ' . $type_where . $public . ' AND entries.approved = 1 AND (entries.public_begin IS NULL OR entries.public_begin <= ' . $now . ') AND (entries.public_end IS NULL OR entries.public_end >= ' . $now . ')';

    $queries['where'] = empty($where2) ? $where1 : [$where1, $where2];

    // エントリーを取得
    $entries = model('select_entries', $queries, [
        'associate' => true,
    ]);

    // エントリーの表示制限
    $temps = [];
    foreach ($entries as $entry) {
        if (isset($entry['id'])) {
            if ($entry['public'] === 'password' && empty($_SESSION['entry_passwords'][$entry['id']])) {
                $entry['title']     = $GLOBALS['setting']['restricted_password_title'] . $entry['title'];
                $entry['text']      = $GLOBALS['setting']['restricted_password_text'];
                $entry['pictures']  = null;
                $entry['thumbnail'] = null;

                // フィールドの値も伏せる（画像・ファイルのフィールドは、公開側でファイルを開けなくなる）
                if (isset($entry['field_sets'])) {
                    $entry['field_sets'] = [];
                }
            } else {
                $entry = service_entry_format($entry);
            }
        }
        $temps[] = $entry;
    }
    $entries = $temps;

    return $entries;
}

/**
 * 公開側で表示する形に整える
 *
 * 本文を本文形式に合わせて出力する形にし、画像（改行区切り）を配列にする
 *
 * @param array $entry
 *
 * @return array
 */
function service_entry_format($entry)
{
    if ($entry['text_type'] === 'none') {
        $entry['text'] = null;
    } elseif ($entry['text_type'] === 'textarea') {
        $entry['text'] = '<p>' . h($entry['text'], true) . '</p>';
    }

    if (!empty($entry['pictures'])) {
        $entry['pictures'] = explode("\n", $entry['pictures']);
    }

    return $entry;
}

/**
 * 公開側の詳細ページのURLを取得
 *
 * ページは /page/<コード>、それ以外の型は /<型コード>/detail/<コード>
 *
 * @param array $entry
 *
 * @return string
 */
function service_entry_url($entry)
{
    if ($entry['type_code'] === 'page') {
        return '/page/' . $entry['code'];
    }

    return '/' . $entry['type_code'] . '/detail/' . $entry['code'];
}

/**
 * 検索できる型を取得
 *
 * 本体と有効なプラグインのデータのうち、search に false を書いていないもの
 *
 * @return array 型のコードをキーにした、データの定義
 */
function service_entry_search_types()
{
    $types = [];
    foreach (app_data() as $code => $definition) {
        if (isset($definition['search']) && $definition['search'] === false) {
            continue;
        }

        $types[$definition['type'] ?? $code] = $definition;
    }

    return $types;
}

/**
 * 公開側のエントリー一覧のURLを取得
 *
 * /entry/、/entry/category/<コード>/、/entry/archive/<年月>/、/entry/tag/<コード>/ のいずれかで、2ページ目以降は page/<ページ>/ を付ける
 *
 * @param string|null $category
 * @param string|null $archive
 * @param int         $page
 * @param string|null $tag
 *
 * @return string
 */
function service_entry_list_url($category = null, $archive = null, $page = 1, $tag = null)
{
    $url = '/entry/';
    if ($category !== null) {
        // 階層の / はエンコードしない（%2F は Apache の既定で404になるため）
        $url .= 'category/' . implode('/', array_map('rawurlencode', explode('/', $category))) . '/';
    } elseif ($archive !== null) {
        $url .= 'archive/' . rawurlencode($archive) . '/';
    } elseif ($tag !== null) {
        $url .= 'tag/' . rawurlencode($tag) . '/';
    }
    if ($page > 1) {
        $url .= 'page/' . intval($page) . '/';
    }

    return $url;
}

/**
 * 公開側のカテゴリーとタグのリンク先を付ける
 *
 * エントリーのカテゴリー・タグはエントリーの一覧（/entry/category/<コード>/・/entry/tag/<コード>/）へ、ほかの型は型をまたいだ検索（/search?categories[]=<コード>・/search?tags[]=<コード>）へ。category_sets・tag_sets の各行に url を足す。ZIPファイルにHTMLを出力するときは検索が動かないので、ほかの型の url は null にする
 *
 * @param array $entry select_entries() の associate で取得したエントリー
 *
 * @return array
 */
function service_entry_set_urls($entry)
{
    $sets = [
        'category_sets' => ['category_code', 'categories'],
        'tag_sets'      => ['tag_code', 'tags'],
    ];
    foreach ($sets as $key => list($column, $parameter)) {
        if (empty($entry[$key]) || !is_array($entry[$key])) {
            continue;
        }

        foreach ($entry[$key] as $index => $set) {
            if (isset($entry['type_code']) && $entry['type_code'] === 'entry') {
                if ($key === 'category_sets') {
                    $entry[$key][$index]['url'] = service_entry_list_url($set[$column]);
                } else {
                    $entry[$key][$index]['url'] = service_entry_list_url(null, null, 1, $set[$column]);
                }
            } elseif (app_export()) {
                $entry[$key][$index]['url'] = null;
            } else {
                $entry[$key][$index]['url'] = '/search?' . $parameter . '[]=' . rawurlencode($set[$column]);
            }
        }
    }

    return $entry;
}

/**
 * 公開側のエントリー一覧のパスを解析
 *
 * $_params のうち mode より後ろを受け取り、絞り込み条件を返す。形が正しくなければ null を返す
 *
 * @param array $params
 *
 * @return array|null ['category' => コード, 'archive' => 年月, 'tag' => コード, 'page' => ページ]
 */
function service_entry_list_parse($params)
{
    // 末尾のスラッシュでできる空の要素は除く
    $params = array_values(array_filter($params, function ($param) {
        return $param !== '';
    }));

    $results = [
        'category' => null,
        'archive'  => null,
        'tag'      => null,
        'page'     => 1,
    ];

    if (isset($params[0], $params[1]) && $params[0] === 'category' && $params[1] !== 'page') {
        // カテゴリーのコードは / で階層にできるので、page の手前までをコードとする（コードの区切りに page は使えない）
        $codes = [];
        for ($i = 1; isset($params[$i]) && $params[$i] !== 'page'; $i++) {
            $codes[] = $params[$i];
        }
        $results['category'] = implode('/', $codes);
        $params = array_slice($params, $i);
    } elseif (isset($params[0], $params[1]) && $params[0] === 'archive' && preg_match('/^\d{4}-\d{2}$/', $params[1])) {
        $results['archive'] = $params[1];
        $params = array_slice($params, 2);
    } elseif (isset($params[0], $params[1]) && $params[0] === 'tag') {
        $results['tag'] = $params[1];
        $params = array_slice($params, 2);
    }
    if (isset($params[0], $params[1]) && $params[0] === 'page' && preg_match('/^[1-9]\d*$/', $params[1])) {
        $results['page'] = intval($params[1]);
        $params = array_slice($params, 2);
    }
    if (!empty($params)) {
        return null;
    }

    return $results;
}

/**
 * 公開側のエントリー一覧の絞り込み条件を、パスで表せる形に変換
 *
 * カテゴリー1つ・年月・タグ1つ・ページだけで絞り込んでいるときに条件を返し、パスで表せない絞り込み（複数のカテゴリー・タグ、カテゴリー・年月・タグの組み合わせ、キーワードなど）があれば null を返す
 *
 * @param array $queries
 *
 * @return array|null ['category' => コード, 'archive' => 年月, 'tag' => コード, 'page' => ページ]
 */
function service_entry_list_filter($queries)
{
    foreach (['type_id', 'public', 'datetime', 'datetime_begin', 'datetime_end', 'title', 'text', 'field_sets', 'keyword'] as $key) {
        if (isset($queries[$key]) && $queries[$key] !== '' && $queries[$key] !== []) {
            return null;
        }
    }

    $results = [
        'category' => null,
        'archive'  => null,
        'tag'      => null,
        'page'     => 1,
    ];

    // カテゴリー
    if (isset($queries['category_sets']) && $queries['category_sets'] !== []) {
        if (!is_array($queries['category_sets']) || count($queries['category_sets']) !== 1 || !is_scalar(reset($queries['category_sets']))) {
            return null;
        }

        $categories = model('select_categories', [
            'where' => [
                'categories.id = :id AND types.code = :type',
                [
                    'id'   => reset($queries['category_sets']),
                    'type' => 'entry',
                ],
            ],
        ], [
            'associate' => true,
        ]);
        if (empty($categories)) {
            return null;
        }
        $results['category'] = $categories[0]['code'];
    }

    // 年月
    if (isset($queries['archive']) && $queries['archive'] !== '') {
        if (!is_string($queries['archive']) || !preg_match('/^\d{4}-\d{2}$/', $queries['archive'])) {
            return null;
        }
        $results['archive'] = $queries['archive'];
    }

    // タグ
    if (isset($queries['tag_sets']) && $queries['tag_sets'] !== []) {
        if (!is_array($queries['tag_sets']) || count($queries['tag_sets']) !== 1 || !is_scalar(reset($queries['tag_sets']))) {
            return null;
        }

        $tags = model('select_tags', [
            'where' => [
                'tags.id = :id',
                [
                    'id' => reset($queries['tag_sets']),
                ],
            ],
        ]);
        if (empty($tags)) {
            return null;
        }
        $results['tag'] = $tags[0]['code'];
    }

    // パスにできるのは、カテゴリー・年月・タグのどれか1つだけ
    if (count(array_filter([$results['category'], $results['archive'], $results['tag']], function ($value) {
        return $value !== null;
    })) > 1) {
        return null;
    }

    // ページ
    if (isset($queries['page'])) {
        if (!is_scalar($queries['page']) || !preg_match('/^[1-9]\d*$/', (string)$queries['page'])) {
            return null;
        }
        $results['page'] = intval($queries['page']);
    }

    return $results;
}

/**
 * 公開側で表示できるファイルの保存先を取得
 *
 * エントリーの公開範囲で判定し、表示できなければ null を返す
 *
 * @param string $target
 * @param string $key
 * @param string $name
 *
 * @return string|null
 */
function service_entry_file_published($target, $key, $name)
{
    // 対象（エントリーの画像はエントリーのID、フィールドのファイルは「<エントリーのID>_<フィールドのID>」）
    if ($target === 'entry' && preg_match('/^\d+$/', $key)) {
        $entry_id = $key;
        $field_id = null;
    } elseif ($target === 'field' && preg_match('/^(\d+)_(\d+)$/', $key, $matches)) {
        $entry_id = $matches[1];
        $field_id = $matches[2];
    } else {
        return null;
    }

    // 公開エントリーの取得には型が要るので、先に型を調べる
    $entries = model('select_entries', [
        'where' => [
            'entries.id = :id',
            [
                'id' => $entry_id,
            ],
        ],
    ], [
        'associate' => true,
    ]);
    if (empty($entries)) {
        return null;
    }

    $entries = service_entry_select_published($entries[0]['type_code'], [
        'where' => [
            'entries.id = :id',
            [
                'id' => $entry_id,
            ],
        ],
    ]);
    if (empty($entries)) {
        return null;
    }
    $entry = $entries[0];

    // 表示しているエントリーのファイルか（パスワード認証の前は画像が外れているので、ここで表示できなくなる）
    if ($target === 'entry') {
        $names = empty($entry['pictures']) ? [] : $entry['pictures'];
        if (!empty($entry['thumbnail'])) {
            $names[] = $entry['thumbnail'];
        }
        if (!in_array($name, $names, true)) {
            return null;
        }
    } elseif (!isset($entry['field_sets'][$field_id]) || $entry['field_sets'][$field_id] !== $name) {
        return null;
    }

    return $GLOBALS['config']['file_target'][$target] . $key . '/' . $name;
}

/**
 * 公開側でファイルを出力
 *
 * /storage/<対象>/<キー>/<ファイル名> のコントローラーから呼ぶ。表示できなければ404で終了する
 *
 * @param string $target
 *
 * @return void
 */
function service_entry_file_output($target)
{
    global $_params;

    // 同じ人の画像を並べて取得できるよう、セッションのロックを外す（この後はセッションに書き込まない）
    session_write_close();

    // ファイル名（拡張子は routing() で分かれているので戻す）
    if ($GLOBALS['config']['storage_protect'] && count($_params) === 5) {
        $file = service_entry_file_published($target, $_params[2], $_params[3] . '.' . $_params[4]);

        if ($file !== null) {
            service_storage_output($file);
        }
    }

    // 表示できないときは、ファイルがあるかどうかも分からないよう、同じ404にする（画像の取得が多いので、画面は組み立てない）
    header('HTTP/1.0 404 Not Found');
    header('Content-Type: text/plain; charset=' . MAIN_CHARSET);

    echo '404 Not Found';
    exit;
}

/**
 * パスワード認証
 *
 * 認証に成功したら、セッションに記録する
 *
 * @param array  $entry
 * @param string $password
 *
 * @return bool
 */
function service_entry_password($entry, $password)
{
    if ($password !== $entry['password']) {
        return false;
    }

    $_SESSION['entry_passwords'][$entry['id']] = true;

    return true;
}

/**
 * エントリーの登録
 *
 * @param array $queries
 * @param array $options
 *
 * @return resource
 */
function service_entry_insert($queries, $options = [])
{
    $files         = $options['files']         ?? [];
    $picture_files = $options['picture_files'] ?? [];

    unset($options['files'], $options['picture_files']);

    // 操作ログの記録
    service_log_record(null, 'entries', 'insert');

    // ユーザー
    if (!empty($_SESSION['auth']['user']['id'])) {
        $queries['values']['user_id'] = $_SESSION['auth']['user']['id'];
    }

    // エントリーを登録
    $resource = model('insert_entries', $queries, $options);
    if (!$resource) {
        error('データを登録できません。');
    }

    // ファイルを保存
    if (!empty($files)) {
        $id = service_entry_inserted_id($queries['values']['type_id'] ?? null, $queries['values']['code'] ?? null);
        if ($id === null) {
            error('登録したデータが見つかりません。');
        }

        service_entry_file_set($id, $files, $picture_files);
    }

    return $resource;
}

/**
 * エントリーの編集
 *
 * @param array $queries
 * @param array $options
 *
 * @return resource
 */
function service_entry_update($queries, $options = [])
{
    $options = [
        'id'             => $options['id']             ?? null,
        'field_sets'     => $options['field_sets']     ?? null,
        'category_sets'  => $options['category_sets']  ?? null,
        'attribute_sets' => $options['attribute_sets'] ?? null,
        'tag_sets'       => $options['tag_sets']       ?? null,
        'files'          => $options['files']          ?? [],
        'picture_files'  => $options['picture_files']  ?? [],
        'update'         => $options['update']         ?? null,
    ];

    // 最終編集日時を確認
    if (isset($options['id']) && isset($options['update']) && (!isset($queries['set']['modified']) || $queries['set']['modified'] !== false)) {
        $entries = model('select_entries', [
            'where' => [
                'id = :id AND modified > :update',
                [
                    'id'     => $options['id'],
                    'update' => $options['update'],
                ],
            ],
        ]);
        if (!empty($entries)) {
            error('編集開始後にデータが更新されています。');
        }
    }

    // 操作ログの記録
    service_log_record(null, 'entries', 'update');

    // エントリーを編集
    $resource = model('update_entries', $queries, $options);
    if (!$resource) {
        error('データを編集できません。');
    }

    // ファイルを保存
    if (!empty($options['files'])) {
        if (empty($options['id'])) {
            error('編集データが見つかりません。');
        }

        service_entry_file_set($options['id'], $options['files'], $options['picture_files']);
    }

    return $resource;
}

/**
 * エントリーの削除
 *
 * @param array $queries
 * @param array $options
 *
 * @return resource
 */
function service_entry_delete($queries, $options = [])
{
    $file = $options['file'] ?? true;

    unset($options['file']);

    // 削除するエントリーのIDを取得（論理削除の後は取得できないので、先に取得する）
    $ids = [];
    if ($file === true) {
        $target = db_placeholder($queries);

        $entries = db_select([
            'select' => 'id',
            'from'   => DATABASE_PREFIX . 'entries AS entries',
            'where'  => $target['where'] ?? '',
            'limit'  => $target['limit'] ?? '',
        ]);
        $ids = array_map('intval', array_column($entries, 'id'));
    }

    // 操作ログの記録
    service_log_record(null, 'entries', 'delete');

    // エントリーを削除
    $resource = model('delete_entries', $queries, $options);
    if (!$resource) {
        error('データを削除できません。');
    }

    // ファイルを削除
    service_entry_file_delete($ids);

    return $resource;
}

/**
 * 登録したエントリーのIDを取得
 *
 * 関連データの登録で db_last_insert_id() が変わるため、型とコードで探す（コードは型ごとに一意）
 *
 * @param int    $type_id
 * @param string $code
 *
 * @return int|null
 */
function service_entry_inserted_id($type_id, $code)
{
    $entries = model('select_entries', [
        'select' => 'id',
        'where'  => [
            'type_id = :type_id AND code = :code',
            [
                'type_id' => $type_id,
                'code'    => $code,
            ],
        ],
    ]);
    if (empty($entries)) {
        return null;
    }

    return intval($entries[0]['id']);
}

/**
 * 型のIDを取得
 *
 * @param string $type 型のコード
 *
 * @return int|null 型が無ければ null
 */
function service_entry_type_id($type)
{
    $types = model('select_types', [
        'select' => 'id',
        'where'  => [
            'code = :code',
            [
                'code' => $type,
            ],
        ],
    ]);

    return empty($types) ? null : intval($types[0]['id']);
}

/**
 * 一括削除の対象を選ぶ（一覧のチェックボックスから、Ajaxで送られた値を型ごとにセッションへ控える）
 *
 * @param string $type 型のコード
 * @param array  $post id と checked（1件）、または list（id => checked。一括選択）
 *
 * @return void
 */
function service_entry_bulk_select($type, $post)
{
    if (!isset($_SESSION['bulk']['entries'][$type])) {
        $_SESSION['bulk']['entries'][$type] = [];
    }

    if (empty($post['id'])) {
        $list = (isset($post['list']) && is_array($post['list'])) ? $post['list'] : [];
    } else {
        $list = [$post['id'] => $post['checked'] ?? '0'];
    }

    foreach ($list as $id => $checked) {
        $id = intval($id);
        if ($id <= 0) {
            continue;
        }
        if ($checked === '1') {
            $_SESSION['bulk']['entries'][$type][$id] = true;
        } else {
            unset($_SESSION['bulk']['entries'][$type][$id]);
        }
    }
}

/**
 * 一括削除の対象を取得（選んだもののうち、その型のものだけ）
 *
 * @param string $type 型のコード
 *
 * @return array
 */
function service_entry_bulk_entries($type)
{
    if (empty($_SESSION['bulk']['entries'][$type])) {
        return [];
    }

    return model('select_entries', [
        'where'    => [
            'entries.id IN(' . implode(',', array_map('intval', array_keys($_SESSION['bulk']['entries'][$type]))) . ') AND types.code = :type',
            [
                'type' => $type,
            ],
        ],
        'order_by' => 'entries.datetime DESC, entries.id',
    ], [
        'associate' => true,
    ]);
}

/**
 * 一括削除の対象を削除
 *
 * @param string $type 型のコード
 *
 * @return void
 */
function service_entry_bulk_clear($type)
{
    $_SESSION['bulk']['entries'][$type] = [];
}

/**
 * 型を指定してエントリーを削除（ほかの型のIDが渡されても削除しない）
 *
 * @param string    $type 型のコード
 * @param int|array $ids     ID、またはIDの配列
 * @param array     $options service_entry_delete() のオプション
 *
 * @return resource|null 型が無いか、IDが無ければ null
 */
function service_entry_delete_typed($type, $ids, $options = [])
{
    $type_id = service_entry_type_id($type);
    $ids     = array_values(array_filter(array_map('intval', (array)$ids), function ($id) {
        return $id > 0;
    }));
    if ($type_id === null || empty($ids)) {
        return null;
    }

    return service_entry_delete([
        'where' => 'id IN(' . implode(',', $ids) . ') AND type_id = ' . $type_id,
    ], $options);
}

/**
 * エントリーの並び順を一括変更
 *
 * @param array $data
 *
 * @return void
 */
function service_entry_sort($data)
{
    // 並び順を更新
    foreach ($data as $id => $sort) {
        if (!preg_match('/^[\w\-\/]+$/', $id)) {
            continue;
        }
        if (!preg_match('/^\d+$/', $sort)) {
            continue;
        }

        $resource = service_entry_update([
            'set'   => [
                'sort' => $sort,
            ],
            'where' => [
                'id = :id',
                [
                    'id' => $id,
                ],
            ],
        ]);
        if (!$resource) {
            error('データを編集できません。');
        }
    }

    return;
}

/**
 * 親のコードを取得
 *
 * コードをスラッシュで区切った階層を末尾から遡り、$codes に含まれる最も近い祖先を親とする
 * （about/staff が無ければ、about/staff/yamada の親は about）
 *
 * @param string $code
 * @param array  $codes
 *
 * @return string|null
 */
function service_entry_parent($code, $codes)
{
    $position = strrpos($code, '/');
    while ($position !== false) {
        $code = substr($code, 0, $position);
        if (in_array($code, $codes, true)) {
            return $code;
        }
        $position = strrpos($code, '/');
    }

    return null;
}

/**
 * ページを一括取得
 *
 * @param string $select
 *
 * @return array
 */
function service_entry_select_pages($select)
{
    $types = model('select_types', [
        'select' => 'id',
        'where'  => 'code = ' . db_escape('page'),
    ]);
    if (empty($types)) {
        return [];
    }

    return model('select_entries', [
        'select' => $select,
        'where'  => [
            'type_id = :type_id',
            [
                'type_id' => $types[0]['id'],
            ],
        ],
    ]);
}

/**
 * ページのコードを一括取得
 *
 * @return array
 */
function service_entry_page_codes()
{
    return array_column(service_entry_select_pages('code'), 'code');
}

/**
 * 親ページを階層順に取得
 *
 * $parent と、その祖先のページを一覧のトップに近い順に返す（パンくずに使う）
 *
 * @param string|null $parent
 *
 * @return array
 */
function service_entry_page_parents($parent)
{
    $parents = [];
    if ($parent === null) {
        return $parents;
    }

    $entries = service_entry_select_pages('code, title');
    $codes   = array_column($entries, 'code');
    $titles  = array_column($entries, 'title', 'code');

    for ($code = $parent; $code !== null; $code = service_entry_parent($code, $codes)) {
        if (!isset($titles[$code])) {
            break;
        }
        array_unshift($parents, [
            'code'  => $code,
            'title' => $titles[$code],
        ]);
    }

    return $parents;
}

/**
 * ページ一覧のURLを取得
 *
 * @param string      $query
 * @param string|null $parent
 *
 * @return string
 */
function service_entry_page_list($query, $parent)
{
    $url = '/admin/page?' . $query;
    if ($parent !== null) {
        $url .= '&parent=' . rawurlencode($parent);
    }

    return $url;
}

/**
 * アップロードされたファイルを一時ファイルに保存（セッションには、返した名前と一時ファイルの場所だけを入れる）
 *
 * 画像としてアップロードされたものは、大きすぎれば設定の大きさに縮小し、サムネイルも一時ファイルに作る（作れなければ、サムネイル無しで保存する）
 *
 * @param string $name     ファイル名
 * @param string $tmp_name アップロードされたファイルの場所
 * @param bool   $image    画像としてアップロードされたか
 *
 * @return array|false ['name' => ファイル名, 'temp' => 一時ファイルの場所, 'temp_thumbnail' => サムネイルの一時ファイルの場所（作ったときだけ）]、保存できなければ false
 */
function service_entry_file_upload($name, $tmp_name, $image = false)
{
    // 古い一時ファイルを削除
    service_storage_temp_clean();

    // ファイル名は利用者の入力なので、一時ファイルの名前には使わない
    $temp = $GLOBALS['config']['file_target']['temp'] . session_id() . '_entry_' . bin2hex(random_bytes(16));

    // 縮小とサムネイルの作成（保存する前の、ローカルのファイルで行う）
    $thumbnail = null;
    $extension = $image ? service_image_extension($name) : null;
    if ($extension !== null) {
        service_image_shrink($tmp_name, $name);

        $local = tempnam(sys_get_temp_dir(), 'image_');
        if ($local !== false) {
            if (service_image_thumbnail($tmp_name, $local, $extension) && service_storage_put($temp . '_thumbnail', file_get_contents($local)) !== false) {
                $thumbnail = $temp . '_thumbnail';
            }

            unlink($local);
        }
    }

    if (service_storage_put($temp, file_get_contents($tmp_name)) === false) {
        if ($thumbnail !== null) {
            service_storage_remove($thumbnail);
        }

        return false;
    }

    $file = [
        'name' => $name,
        'temp' => $temp,
    ];
    if ($thumbnail !== null) {
        $file['temp_thumbnail'] = $thumbnail;
    }

    return $file;
}

/**
 * アップロードされたファイルを保存するときの名前を取得
 *
 * service_entry_file_set() が保存する名前と同じ（拡張子より前を rawurlencode() する）。画像の一括アップロードでは、この名前を picture_files に入れる
 *
 * @param string $name ファイル名
 *
 * @return string|null 拡張子が無ければ null
 */
function service_entry_file_name($name)
{
    if (!preg_match('/(.*)\.(.*)$/', $name, $matches)) {
        return null;
    }

    return rawurlencode($matches[1]) . '.' . $matches[2];
}

/**
 * アップロードされたファイルの内容を取得（一時ファイルから読む。以前の形でセッションに内容があれば、それを返す）
 *
 * @param array $file
 *
 * @return string|null
 */
function service_entry_file_data($file)
{
    if (isset($file['temp'])) {
        return service_storage_exist($file['temp']) ? service_storage_get($file['temp']) : null;
    }

    return $file['data'] ?? null;
}

/**
 * アップロードされたファイルの情報を破棄（一時ファイルも削除する）
 *
 * @return void
 */
function service_entry_file_clear()
{
    if (isset($_SESSION['file'])) {
        array_walk_recursive($_SESSION['file'], function ($value, $key) {
            if (($key === 'temp' || $key === 'temp_thumbnail') && service_storage_exist($value)) {
                service_storage_remove($value);
            }
        });
    }

    unset($_SESSION['file']);
}

/**
 * エントリーのファイルを更新
 *
 * アップロードされたファイルを保存し、削除を指定されたものと、選ばれなくなった画像を削除する。ひも付け（field_sets・thumbnail・pictures）も合わせて更新する
 *
 * @param string $entry_id
 * @param array  $files         アップロードされたファイル（$_SESSION['file'] の形）
 * @param array  $picture_files 選ばれている画像の名前（保存するときの名前）
 *
 * @return void
 */
function service_entry_file_set($entry_id, $files, $picture_files)
{
    // フィールドの画像とエントリーのサムネイルを削除
    foreach (array_keys($files) as $file) {
        if (preg_match('/^field__(.*)$/', $file, $matches)) {
            $target = 'field';
            $field  = $matches[1];
            $key    = $entry_id . '_' . $matches[1];
        } elseif (preg_match('/^field_(.*)_(.*)$/', $file, $matches)) {
            $target = 'field';
            $field  = $matches[2];
            $key    = $matches[1] . '_' . $matches[2];
        } else {
            $target = 'entry';
            $field  = null;
            $key    = intval($entry_id);
        }
        if (!empty($files[$file]['delete']) || !empty($files[$file]['name'])) {
            if ($target === 'field') {
                // フィールドの画像を削除
                $field_sets = model('select_field_sets', [
                    'select' => 'text',
                    'where'  => [
                        'field_id = :field_id AND entry_id = :entry_id',
                        [
                            'field_id' => $field,
                            'entry_id' => $entry_id,
                        ],
                    ],
                ]);
                if (!empty($field_sets)) {
                    $field_set = $field_sets[0];

                    if (service_storage_exist($GLOBALS['config']['file_target']['field'] . $key . '/' . $field_set['text'])) {
                        service_entry_file_remove($GLOBALS['config']['file_target']['field'] . $key . '/' . $field_set['text']);

                        $resource = model('delete_field_sets', [
                            'where' => [
                                'field_id = :field_id AND entry_id = :entry_id',
                                [
                                    'field_id' => $field,
                                    'entry_id' => $entry_id,
                                ],
                            ],
                        ]);
                        if (!$resource) {
                            error('データを削除できません。');
                        }
                    }
                }
            } else {
                // エントリーのサムネイルを削除
                $entries = model('select_entries', [
                    'select' => 'thumbnail',
                    'where'  => [
                        'id = :id',
                        [
                            'id' => $entry_id,
                        ],
                    ],
                ]);
                if (empty($entries)) {
                    error('編集データが見つかりません。');
                } else {
                    $entry = $entries[0];
                }

                if (service_storage_exist($GLOBALS['config']['file_target']['entry'] . intval($entry_id) . '/' . $entry['thumbnail'])) {
                    service_entry_file_remove($GLOBALS['config']['file_target']['entry'] . intval($entry_id) . '/' . $entry['thumbnail']);

                    $resource = model('update_entries', [
                        'set'    => [
                            'modified'  => false,
                            'thumbnail' => null,
                        ],
                        'where'  => [
                            'id = :id',
                            [
                                'id' => $entry_id,
                            ],
                        ],
                    ]);
                    if (!$resource) {
                        error('データを編集できません。');
                    }
                }
            }
        }
    }

    // エントリーの画像を削除
    $entries = model('select_entries', [
        'select' => 'pictures',
        'where'  => [
            'id = :id',
            [
                'id' => $entry_id,
            ],
        ],
    ]);
    if (empty($entries)) {
        error('編集データが見つかりません。');
    } elseif (!empty($entries[0]['pictures'])) {
        $pictures = explode("\n", $entries[0]['pictures']);

        foreach ($pictures as $picture) {
            if (in_array($picture, $picture_files)) {
                continue;
            }

            if (service_storage_exist($GLOBALS['config']['file_target']['entry'] . intval($entry_id) . '/' . $picture)) {
                service_entry_file_remove($GLOBALS['config']['file_target']['entry'] . intval($entry_id) . '/' . $picture);
            }
        }
    }

    // フィールドの画像とエントリーのサムネイルを保存
    foreach (array_keys($files) as $file) {
        if (preg_match('/^field__(.*)$/', $file, $matches)) {
            $target = 'field';
            $field  = $matches[1];
            $key    = $entry_id . '_' . $matches[1];
        } elseif (preg_match('/^field_(.*)_(.*)$/', $file, $matches)) {
            $target = 'field';
            $field  = $matches[2];
            $key    = $matches[1] . '_' . $matches[2];
        } else {
            $target = 'entry';
            $field  = null;
            $key    = intval($entry_id);
        }
        if (!empty($files[$file][0])) {
            // エントリーの画像を保存
            $directory = $GLOBALS['config']['file_target'][$target] . $key . '/';
            $suffix    = '';

            service_storage_put($directory);

            foreach ($files[$file] as $data) {
                if (preg_match('/(.*)\.(.*)$/', $data['name'], $matches)) {
                    $filename = rawurlencode($matches[1]) . $suffix . '.' . $matches[2];

                    if (!in_array($filename, $picture_files)) {
                        continue;
                    }

                    if (service_entry_file_put($directory . $filename, $data) === false) {
                        error('ファイル ' . $filename . ' を保存できません。');
                    }
                }
            }
        } elseif (empty($files[$file]['delete']) && !empty($files[$file]['name'])) {
            if (preg_match('/(.*)\.(.*)$/', $files[$file]['name'], $matches)) {
                // フィールドの画像とエントリーのサムネイルを保存
                $directory = $GLOBALS['config']['file_target'][$target] . $key . '/';
                $suffix    = '';
                $filename  = rawurlencode($matches[1]) . $suffix . '.' . $matches[2];

                service_storage_put($directory);

                if (service_entry_file_put($directory . $filename, $files[$file]) === false) {
                    error('ファイル ' . $filename . ' を保存できません。');
                } else {
                    if ($target === 'field') {
                        // フィールドの画像を更新
                        $resource = model('insert_field_sets', [
                            'values' => [
                                'field_id' => $field,
                                'entry_id' => $entry_id,
                                'text'     => $filename,
                            ],
                        ]);
                        if (!$resource) {
                            error('データを登録できません。');
                        }
                    } else {
                        // エントリーのサムネイルを更新
                        $resource = model('update_entries', [
                            'set'    => [
                                'modified'  => false,
                                'thumbnail' => $filename,
                            ],
                            'where'  => [
                                'id = :id',
                                [
                                    'id' => $entry_id,
                                ],
                            ],
                        ]);
                        if (!$resource) {
                            error('データを編集できません。');
                        }
                    }
                }
            } else {
                error('ファイル ' . $files[$file]['name'] . ' の拡張子を取得できません。');
            }
        }
    }

    // エントリーの画像を更新
    $pictures = null;
    if (!empty($picture_files)) {
        $pictures = implode("\n", $picture_files);
    }
    $resource = model('update_entries', [
        'set'    => [
            'modified' => false,
            'pictures' => $pictures,
        ],
        'where'  => [
            'id = :id',
            [
                'id' => $entry_id,
            ],
        ],
    ]);
    if (!$resource) {
        error('データを編集できません。');
    }
}

/**
 * アップロードされたファイルを保存（一時ファイルがあれば複製する。内容を読み込まないので、大きなファイルでもメモリを使わない。一時ファイルは呼び出し側が後で削除する）
 *
 * サムネイルは、保存先と同じディレクトリの thumbnails の中に置く（app_file_thumbnail()）
 *
 * @param string $key
 * @param array  $file ['name' => ファイル名, 'temp' => 一時ファイルの場所, 'temp_thumbnail' => サムネイルの一時ファイルの場所（省略可）] または ['name' => ファイル名, 'data' => 内容]
 *
 * @return bool
 */
function service_entry_file_put($key, $file)
{
    if (isset($file['temp'])) {
        if (!service_storage_exist($file['temp'])) {
            return false;
        }

        $result = service_storage_copy($key, $file['temp']);
    } else {
        $result = service_storage_put($key, $file['data']);
    }
    if ($result === false) {
        return false;
    }

    // サムネイルの一時ファイルがあれば、一緒に複製する（無ければ、同じ名前の前のファイルのサムネイルが残らないように削除する）
    $thumbnail = app_file_thumbnail($key);

    if (isset($file['temp_thumbnail']) && service_storage_exist($file['temp_thumbnail'])) {
        service_storage_put(dirname($thumbnail) . '/');
        service_storage_copy($thumbnail, $file['temp_thumbnail']);
    } elseif (service_storage_exist($thumbnail)) {
        service_storage_remove($thumbnail);
    }

    return $result;
}

/**
 * 保存したファイルを削除（サムネイルがあれば一緒に削除する）
 *
 * @param string $key
 *
 * @return bool
 */
function service_entry_file_remove($key)
{
    $thumbnail = app_file_thumbnail($key);

    if (service_storage_exist($thumbnail)) {
        service_storage_remove($thumbnail);
    }

    return service_storage_remove($key);
}

/**
 * エントリーのファイルをすべて削除
 *
 * エントリーの画像のディレクトリと、画像・ファイルの種類のフィールドのディレクトリを、中のサムネイルごと削除する
 *
 * @param array $ids エントリーのID
 *
 * @return void
 */
function service_entry_file_delete($ids)
{
    if (empty($ids)) {
        return;
    }

    $fields = model('select_fields', [
        'select' => 'id',
        'where'  => 'kind = ' . db_escape('image') . ' OR kind = ' . db_escape('file'),
    ]);
    $field_ids = array_column($fields, 'id');

    foreach ($ids as $id) {
        service_storage_remove($GLOBALS['config']['file_target']['entry'] . intval($id) . '/');

        foreach ($field_ids as $field_id) {
            service_storage_remove($GLOBALS['config']['file_target']['field'] . intval($id) . '_' . intval($field_id) . '/');
        }
    }
}

/**
 * 選んでいるIDの一覧を取得
 *
 * 保存済みのデータ（select_entries() の associate で付くひも付けの行）でも、送信された値（IDの配列）でも、IDの文字列の配列にする
 *
 * @param array  $sets ひも付け（tag_sets など）
 * @param string $key  行のときのIDのキー（tag_id など）
 *
 * @return array
 */
function service_entry_set_ids($sets, $key)
{
    $ids = [];
    foreach ((array)$sets as $set) {
        if (is_array($set)) {
            if (isset($set[$key])) {
                $ids[] = (string)$set[$key];
            }
        } elseif (is_scalar($set)) {
            $ids[] = (string)$set;
        }
    }

    return $ids;
}

/**
 * 入力画面の確認に表示する内容を作成
 *
 * 検証の結果、選んだカテゴリー・属性・タグの名前、公開側のURL、画像・ファイルの表示先を返す。画像・ファイルは、入力画面でアップロードしたもの（セッション）があればそれを、無ければ登録済みのものを使う
 *
 * @param array $entry      入力内容（normalize_entries() で整理したもの）
 * @param array $type       型
 * @param array $fields     型のフィールド
 * @param array $categories 型のカテゴリー
 * @param array $attributes 属性
 * @param array $tags       タグ（タグの欄を出さない画面では省略できる）
 *
 * @return array
 */
function service_entry_preview($entry, $type, $fields, $categories, $attributes, $tags = [])
{
    $preview = [
        'warnings'   => model('validate_entries', $entry),
        'url'        => service_entry_url([
            'type_code' => $type['code'],
            'code'      => $entry['code'],
        ]),
        'categories' => [],
        'attributes' => [],
        'tags'       => [],
        'pictures'   => [],
        'thumbnail'  => null,
        'files'      => [],
    ];

    // カテゴリーと属性の名前
    foreach ($categories as $category) {
        if (in_array($category['id'], $entry['category_sets'])) {
            $preview['categories'][] = $category['name'];
        }
    }
    foreach ($attributes as $attribute) {
        if (in_array($attribute['id'], $entry['attribute_sets'])) {
            $preview['attributes'][] = $attribute['name'];
        }
    }
    $tag_ids = service_entry_set_ids($entry['tag_sets'] ?? [], 'tag_id');
    foreach ($tags as $tag) {
        if (in_array((string)$tag['id'], $tag_ids, true)) {
            $preview['tags'][] = $tag['name'];
        }
    }

    // 登録済みのファイル
    $stored = [
        'pictures'  => [],
        'thumbnail' => null,
        'fields'    => [],
    ];
    if (!empty($entry['id'])) {
        $entries = model('select_entries', [
            'where' => [
                'id = :id AND type_id = :type_id',
                [
                    'id'      => $entry['id'],
                    'type_id' => $type['id'],
                ],
            ],
        ]);
        if (!empty($entries)) {
            $stored['pictures']  = $entries[0]['pictures'] ? explode("\n", $entries[0]['pictures']) : [];
            $stored['thumbnail'] = $entries[0]['thumbnail'];

            $field_sets = model('select_field_sets', [
                'where' => [
                    'entry_id = :entry_id',
                    [
                        'entry_id' => $entries[0]['id'],
                    ],
                ],
            ]);
            foreach ($field_sets as $field_set) {
                $stored['fields'][$field_set['field_id']] = $field_set['text'];
            }
        }
    }

    $url = MAIN_FILE . '/admin/file?_type=image&size=thumbnail';
    $id  = empty($entry['id']) ? '' : '&id=' . intval($entry['id']);

    // 画像（入力画面で並べた順。同じ名前をアップロードし直したときは、後のものを使う）
    $uploads = $_SESSION['file']['entry']['pictures'] ?? [];
    foreach ($entry['picture_files'] as $name) {
        $index = null;
        foreach ($uploads as $key => $upload) {
            if (is_int($key) && isset($upload['name']) && service_entry_file_name($upload['name']) === $name) {
                $index = $key;
            }
        }
        if ($index !== null) {
            $preview['pictures'][] = $url . '&target=entry&key=pictures&format=image&index=' . $index;
        } elseif (($index = array_search($name, $stored['pictures'], true)) !== false) {
            $preview['pictures'][] = $url . '&target=entry&key=pictures&format=image&index=' . $index . $id;
        }
    }

    // サムネイル
    $upload = $_SESSION['file']['entry']['thumbnail'] ?? [];
    if (!empty($upload['delete'])) {
    } elseif (!empty($upload['name'])) {
        $preview['thumbnail'] = $url . '&target=entry&key=thumbnail&format=image';
    } elseif (!empty($stored['thumbnail'])) {
        $preview['thumbnail'] = $url . '&target=entry&key=thumbnail&format=image' . $id;
    }

    // フィールドの画像・ファイル（画像は表示先、ファイルは名前だけ）
    foreach ($fields as $field) {
        if ($field['kind'] !== 'image' && $field['kind'] !== 'file') {
            continue;
        }

        $key    = 'field_' . $entry['id'] . '_' . $field['id'];
        $upload = $_SESSION['file']['field'][$key] ?? [];
        if (!empty($upload['delete'])) {
            continue;
        } elseif (!empty($upload['name'])) {
            $preview['files'][$field['id']] = [
                'name' => $upload['name'],
                'url'  => $field['kind'] === 'image' ? $url . '&target=field&key=' . $key . '&format=image' : null,
            ];
        } elseif (!empty($stored['fields'][$field['id']])) {
            $preview['files'][$field['id']] = [
                'name' => rawurldecode($stored['fields'][$field['id']]),
                'url'  => $field['kind'] === 'image' ? $url . '&target=field&key=' . $key . '&format=image' . $id : null,
            ];
        }
    }

    return $preview;
}
