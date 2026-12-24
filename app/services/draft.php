<?php

import('app/services/log.php');
import('app/services/entry.php');

/**
 * 下書きにする項目
 *
 * 公開範囲・公開期間・パスワード・属性は、意図しない公開を避けるため含めない（下書きを反映しても、見られる人は変わらない）。画像・ファイルも含めない
 *
 * @return array
 */
function service_draft_keys()
{
    return ['datetime', 'code', 'title', 'text', 'text_type', 'comment', 'field_sets', 'category_sets', 'tag_sets'];
}

/**
 * 下書きに含めないフィールド（画像・ファイルの種類）のIDを取得
 *
 * @param int $type_id
 *
 * @return array IDの文字列の配列
 */
function service_draft_file_fields($type_id)
{
    $fields = model('select_fields', [
        'select' => 'id',
        'where'  => [
            'type_id = :type_id AND (kind = ' . db_escape('image') . ' OR kind = ' . db_escape('file') . ')',
            [
                'type_id' => $type_id,
            ],
        ],
    ]);

    return array_map('strval', array_column($fields, 'id'));
}

/**
 * 下書きに保存する内容を作成
 *
 * 入力画面の内容（normalize_entries() で整理したもの）から、下書きにする項目だけを取り出す
 *
 * @param array $entry
 *
 * @return array
 */
function service_draft_data($entry)
{
    $file_fields = service_draft_file_fields($entry['type_id'] ?? 0);

    $data = [];
    foreach (service_draft_keys() as $key) {
        if ($key === 'field_sets') {
            $data[$key] = [];
            foreach ((array)($entry['field_sets'] ?? []) as $field_id => $text) {
                if (in_array((string)$field_id, $file_fields, true)) {
                    continue;
                }
                $data[$key][(string)$field_id] = is_array($text) ? implode("\n", $text) : (string)$text;
            }
        } elseif ($key === 'category_sets') {
            $data[$key] = service_entry_set_ids($entry['category_sets'] ?? [], 'category_id');
        } elseif ($key === 'tag_sets') {
            $data[$key] = service_entry_set_ids($entry['tag_sets'] ?? [], 'tag_id');
        } else {
            $data[$key] = isset($entry[$key]) && is_scalar($entry[$key]) ? (string)$entry[$key] : null;
        }
    }

    return $data;
}

/**
 * 下書きを取得
 *
 * 内容（data）は配列にして返す。url は公開側の詳細ページのURL（今のコードのもの）、changed は下書きを保存した後にエントリーが更新されたか
 *
 * @param int $entry_id
 *
 * @return array|null 下書きが無ければ null
 */
function service_draft_select($entry_id)
{
    $drafts = model('select_drafts', [
        'where' => [
            'drafts.entry_id = :entry_id',
            [
                'entry_id' => $entry_id,
            ],
        ],
    ], [
        'associate' => true,
    ]);
    if (empty($drafts)) {
        return null;
    }
    $draft = $drafts[0];

    $data = json_decode($draft['data'], true);

    $draft['data']    = is_array($data) ? $data : [];
    $draft['url']     = service_entry_url([
        'type_code' => $draft['type_code'],
        'code'      => $draft['entry_code'],
    ]);
    $draft['changed'] = $draft['base'] !== $draft['entry_modified'];

    return $draft;
}

/**
 * 下書きの一覧を取得
 *
 * 保存の新しい順。各行に、下書きのタイトル（title）・公開側のURL（url）・保存した後にエントリーが更新されたか（changed）・入力画面のURL（form。データの定義に無い型は null）を足す
 *
 * @return array
 */
function service_draft_select_all()
{
    $drafts = model('select_drafts', [
        'order_by' => 'drafts.modified DESC, drafts.id DESC',
    ], [
        'associate' => true,
    ]);

    foreach ($drafts as $index => $draft) {
        $data       = json_decode($draft['data'], true);
        $definition = app_data_type($draft['type_code']);

        $drafts[$index]['title']   = is_array($data) && isset($data['title']) && $data['title'] !== '' ? $data['title'] : $draft['entry_title'];
        $drafts[$index]['url']     = service_entry_url([
            'type_code' => $draft['type_code'],
            'code'      => $draft['entry_code'],
        ]);
        $drafts[$index]['changed'] = $draft['base'] !== $draft['entry_modified'];
        $drafts[$index]['form']    = $definition['form'] ?? null;
        $drafts[$index]['type']    = $definition['name'] ?? $draft['type_name'];

        unset($drafts[$index]['data']);
    }

    return $drafts;
}

/**
 * 下書きを保存
 *
 * エントリーごとに1件だけ持つ（すでにあれば置き換える）
 *
 * @param array  $entry 入力画面の内容（id と type_id を含む）
 * @param string $base  下書きの元にしたエントリーの更新日時
 *
 * @return resource
 */
function service_draft_save($entry, $base)
{
    $data = json_encode(service_draft_data($entry), JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    if ($data === false) {
        error('下書きを保存できません。');
    }

    $drafts = model('select_drafts', [
        'select' => 'id',
        'where'  => [
            'entry_id = :entry_id',
            [
                'entry_id' => $entry['id'],
            ],
        ],
    ]);

    $values = [
        'user_id' => $_SESSION['auth']['user']['id'] ?? '',
        'base'    => $base,
        'data'    => $data,
    ];

    if (empty($drafts)) {
        // 操作ログの記録
        service_log_record(null, 'drafts', 'insert');

        // 下書きを登録
        $resource = model('insert_drafts', [
            'values' => [
                'entry_id' => intval($entry['id']),
            ] + $values,
        ]);
        if (!$resource) {
            error('データを登録できません。');
        }
    } else {
        // 操作ログの記録
        service_log_record(null, 'drafts', 'update');

        // 下書きを編集
        $resource = model('update_drafts', [
            'set'   => $values,
            'where' => [
                'id = :id',
                [
                    'id' => $drafts[0]['id'],
                ],
            ],
        ]);
        if (!$resource) {
            error('データを編集できません。');
        }
    }

    return $resource;
}

/**
 * 下書きを削除
 *
 * @param int $entry_id
 *
 * @return resource
 */
function service_draft_delete($entry_id)
{
    // 操作ログの記録
    service_log_record(null, 'drafts', 'delete');

    // 下書きを削除
    $resource = model('delete_drafts', [
        'where' => [
            'entry_id = :entry_id',
            [
                'entry_id' => $entry_id,
            ],
        ],
    ]);
    if (!$resource) {
        error('データを削除できません。');
    }

    return $resource;
}

/**
 * エントリーに下書きを重ねる
 *
 * select_entries() の associate で取得したエントリーの、下書きにある項目だけを置き換える。画像・ファイルのフィールドは今の値のまま
 *
 * @param array $entry
 * @param array $data  下書きの内容
 *
 * @return array
 */
function service_draft_merge($entry, $data)
{
    foreach (['datetime', 'code', 'title', 'text', 'text_type', 'comment'] as $key) {
        if (array_key_exists($key, $data)) {
            $entry[$key] = $data[$key];
        }
    }

    // フィールド（画像・ファイルの種類は今の値を残す）
    if (isset($data['field_sets']) && is_array($data['field_sets'])) {
        $file_fields = service_draft_file_fields($entry['type_id']);

        $field_sets = [];
        foreach ((array)($entry['field_sets'] ?? []) as $field_id => $text) {
            if (in_array((string)$field_id, $file_fields, true)) {
                $field_sets[$field_id] = $text;
            }
        }
        foreach ($data['field_sets'] as $field_id => $text) {
            if (!in_array((string)$field_id, $file_fields, true)) {
                $field_sets[$field_id] = $text;
            }
        }
        $entry['field_sets'] = $field_sets;
    }

    // カテゴリーとタグ（保存済みのひも付けと同じ形の行にする）
    if (isset($data['category_sets']) && is_array($data['category_sets'])) {
        $entry['category_sets'] = service_draft_category_sets($entry, $data['category_sets']);
    }
    if (isset($data['tag_sets']) && is_array($data['tag_sets'])) {
        $entry['tag_sets'] = service_draft_tag_sets($entry, $data['tag_sets']);
    }

    return $entry;
}

/**
 * 下書きのカテゴリーを、保存済みのひも付けと同じ形にする
 *
 * select_category_sets() の associate の行と同じキーにする。エントリーの型に無いカテゴリーと、削除したカテゴリーは除く
 *
 * @param array $entry
 * @param array $ids   カテゴリーのID
 *
 * @return array
 */
function service_draft_category_sets($entry, $ids)
{
    $ids = service_draft_ids($ids);
    if (empty($ids)) {
        return [];
    }

    $categories = model('select_categories', [
        'where'    => [
            'id IN(' . implode(',', $ids) . ') AND type_id = :type_id',
            [
                'type_id' => $entry['type_id'],
            ],
        ],
        'order_by' => 'sort, id',
    ]);

    $sets = [];
    foreach ($categories as $category) {
        $sets[] = [
            'category_id'      => $category['id'],
            'entry_id'         => $entry['id'],
            'category_type_id' => $category['type_id'],
            'category_code'    => $category['code'],
            'category_name'    => $category['name'],
            'category_sort'    => $category['sort'],
        ];
    }

    return $sets;
}

/**
 * 下書きのタグを、保存済みのひも付けと同じ形にする
 *
 * select_tag_sets() の associate の行と同じキーにする。削除したタグは除く
 *
 * @param array $entry
 * @param array $ids   タグのID
 *
 * @return array
 */
function service_draft_tag_sets($entry, $ids)
{
    $ids = service_draft_ids($ids);
    if (empty($ids)) {
        return [];
    }

    $tags = model('select_tags', [
        'where'    => 'tags.id IN(' . implode(',', $ids) . ')',
        'order_by' => 'tags.sort, tags.id',
    ]);

    $sets = [];
    foreach ($tags as $tag) {
        $sets[] = [
            'tag_id'   => $tag['id'],
            'entry_id' => $entry['id'],
            'tag_code' => $tag['code'],
            'tag_name' => $tag['name'],
            'tag_sort' => $tag['sort'],
        ];
    }

    return $sets;
}

/**
 * IDの配列を整える（数字だけを、重複を除いて整数にする）
 *
 * @param array $ids
 *
 * @return array
 */
function service_draft_ids($ids)
{
    $results = [];
    foreach ((array)$ids as $id) {
        if (is_scalar($id) && preg_match('/^\d+$/', (string)$id) && intval($id) > 0 && !in_array(intval($id), $results, true)) {
            $results[] = intval($id);
        }
    }

    return $results;
}

/**
 * 入力画面から下書きを保存・破棄
 *
 * 入力画面のコントローラーで、POSTの view が draft（保存）か draft_delete（破棄）のときに呼ぶ。終わったら入力画面へリダイレクトする（保存した後は、下書きを読み込んだ状態で開く）
 *
 * @param string $type   型のコード
 * @param array  $entry  入力画面の内容（normalize_entries() で整理したもの）
 * @param string $exec   draft か draft_delete
 * @param bool   $loaded 下書きを読み込んだ入力画面から送られたか
 *
 * @return void
 */
function service_draft_post($type, $entry, $exec, $loaded)
{
    $definition = app_data_type($type);
    if ($definition === null || empty($definition['form'])) {
        error('不正なアクセスです。');
    }

    // 対象のエントリー（下書きは登録済みのエントリーにだけ持てる）
    if (empty($entry['id'])) {
        error('下書きは、登録済みのエントリーにだけ保存できます。');
    }
    $entries = model('select_entries', [
        'where' => [
            'entries.id = :id AND types.code = :type',
            [
                'id'   => $entry['id'],
                'type' => $type,
            ],
        ],
    ], [
        'associate' => true,
    ]);
    if (empty($entries)) {
        error('編集データが見つかりません。');
    }
    $entry['id']      = $entries[0]['id'];
    $entry['type_id'] = $entries[0]['type_id'];

    // トランザクションを開始
    db_transaction();

    if ($exec === 'draft') {
        // 編集を始めた後に、エントリーが更新されていないか
        if (isset($_SESSION['update']['entry']) && $entries[0]['modified'] > $_SESSION['update']['entry']) {
            error('編集開始後にデータが更新されています。');
        }

        // 下書きを読み込んで直したときは、元にしたエントリーの更新日時を引き継ぐ（その後の更新に気付けるように）
        $base = $entries[0]['modified'];
        if ($loaded) {
            $draft = service_draft_select($entries[0]['id']);
            if ($draft !== null) {
                $base = $draft['base'];
            }
        }

        // 下書きを保存
        service_draft_save($entry, $base);

        $url = $definition['form'] . '?id=' . intval($entries[0]['id']) . '&draft=1&ok=draft';
    } else {
        // 下書きを削除
        service_draft_delete($entries[0]['id']);

        $url = $definition['form'] . '?id=' . intval($entries[0]['id']) . '&ok=draft_delete';
    }

    // トランザクションを終了
    db_commit();

    // リダイレクト
    redirect($url);
}

/**
 * 入力画面に表示する下書きの情報を取得
 *
 * @param array $entry  入力画面のエントリー
 * @param bool  $loaded 下書きを読み込んで開いたか
 *
 * @return array ['draft' => 下書き（無ければ null）, 'loaded' => 下書きを読み込んでいるか, 'form' => 入力画面のURL（下書きが無ければ null）]
 */
function service_draft_form($entry, $loaded)
{
    $draft = empty($entry['id']) ? null : service_draft_select($entry['id']);

    $form = null;
    if ($draft !== null) {
        $definition = app_data_type($draft['type_code']);
        $form       = $definition['form'] ?? null;
    }

    return [
        'draft'  => $draft,
        'loaded' => $draft !== null && $loaded,
        'form'   => $form,
    ];
}

/**
 * 公開側の詳細ページで、下書きを重ねたエントリーを取得
 *
 * ?draft を付けたGETで、ログイン中の投稿者以上のときだけ。公開範囲・公開期間・承認に関係なく取得する（非公開のエントリーも確かめられる）。下書きが無ければ今の内容を返す。
 * 対象でなければ null を返すので、呼び出し側は今までどおり service_entry_select_published() で取得する
 *
 * @param string $type 型のコード
 * @param string $code エントリーのコード（今のコード）
 *
 * @return array|null service_entry_select_published() と同じ形（1件の配列）
 */
function service_draft_preview($type, $code)
{
    global $_view;

    if ($_SERVER['REQUEST_METHOD'] !== 'GET' || !isset($_GET['draft'])) {
        return null;
    }
    if (!isset($GLOBALS['authority']['power']) || $GLOBALS['authority']['power'] < 2) {
        return null;
    }

    $entries = model('select_entries', [
        'where' => [
            'entries.code = :code AND types.code = :type',
            [
                'code' => $code,
                'type' => $type,
            ],
        ],
    ], [
        'associate' => true,
    ]);
    if (empty($entries)) {
        return null;
    }
    $entry = $entries[0];

    // 下書きを重ねる
    $draft = service_draft_select($entry['id']);
    if ($draft !== null) {
        $entry = service_draft_merge($entry, $draft['data']);
    }

    // プレビューではコメントを受け付けない
    $entry['comment'] = 'closed';

    // 検索エンジンに登録させず、ブラウザなどにも残さない
    header('X-Robots-Tag: noindex');
    header('Cache-Control: private, no-store');

    // プレビューであることを画面の下に出す（テーマに関係なく出るよう、フッターのスクリプトの位置に入れる）
    if ($draft === null) {
        $message = '下書きはありません。保存されている内容を表示しています。';
    } else {
        $message = '下書きのプレビューです。公開中の内容は変わっていません。';
    }
    $_view['script'] = ($_view['script'] ?? '') . '<div class="entry-draft-preview" style="position: fixed; right: 0; bottom: 0; left: 0; z-index: 2000; padding: 0.5rem 1rem; border-top: 1px solid #ffe69c; background: #fff3cd; color: #664d03; text-align: center;">' . t($message, true) . '</div>' . "\n";

    return [service_entry_format($entry)];
}

/**
 * 下書きの差分を作成
 *
 * 公開中の内容（エントリー）と、下書きを重ねた内容を、下書きにする項目ごとに比べる。本文と複数行のフィールドは、行ごとの差分も作る
 *
 * @param array $entry select_entries() の associate で取得したエントリー
 * @param array $data  下書きの内容
 *
 * @return array 項目ごとの ['name' => 名前, 'changed' => 変わったか, 'before' => 公開中の値, 'after' => 下書きの値, 'lines' => 行ごとの差分（複数行の項目で、変わったときだけ。ほかは null）]
 */
function service_draft_diff($entry, $data)
{
    $after   = service_draft_merge($entry, $data);
    $options = $GLOBALS['config']['option']['entry'];
    $html    = ['html', 'wysiwyg'];

    $items = [];

    // 日時・コード・タイトル・本文形式・本文
    $items[] = service_draft_diff_item('日時', substr((string)$entry['datetime'], 0, 16), substr((string)$after['datetime'], 0, 16));
    $items[] = service_draft_diff_item('コード', $entry['code'], $after['code']);
    $items[] = service_draft_diff_item('タイトル', $entry['title'], $after['title']);
    $items[] = service_draft_diff_item('本文形式', $options['text_type'][$entry['text_type']] ?? $entry['text_type'], $options['text_type'][$after['text_type']] ?? $after['text_type']);
    $items[] = service_draft_diff_item('本文', $entry['text'], $after['text'], true, in_array($entry['text_type'], $html, true) || in_array($after['text_type'], $html, true));

    // フィールド（画像・ファイルの種類は下書きに含めないので比べない）
    $fields = model('select_fields', [
        'where'    => [
            'type_id = :type_id AND kind != ' . db_escape('image') . ' AND kind != ' . db_escape('file'),
            [
                'type_id' => $entry['type_id'],
            ],
        ],
        'order_by' => 'sort, id',
    ]);
    foreach ($fields as $field) {
        $before_value = (string)($entry['field_sets'][$field['id']] ?? '');
        $after_value  = (string)($after['field_sets'][$field['id']] ?? '');

        if (in_array($field['kind'], ['textarea', 'html', 'wysiwyg'], true)) {
            $items[] = service_draft_diff_item($field['name'], $before_value, $after_value, true, in_array($field['kind'], $html, true));
        } else {
            // 複数選べる種類は改行区切りなので、読点でつないで出す
            $items[] = service_draft_diff_item($field['name'], str_replace("\n", '、', $before_value), str_replace("\n", '、', $after_value));
        }
    }

    // カテゴリー・タグ（IDで比べ、名前で出す）
    foreach ([['カテゴリー', 'category_sets', 'category_id', 'category_name'], ['タグ', 'tag_sets', 'tag_id', 'tag_name']] as list($name, $key, $id, $label)) {
        $before_ids = array_map('intval', array_column((array)$entry[$key], $id));
        $after_ids  = array_map('intval', array_column((array)$after[$key], $id));
        sort($before_ids);
        sort($after_ids);

        $items[] = service_draft_diff_item($name, implode('、', array_column((array)$entry[$key], $label)), implode('、', array_column((array)$after[$key], $label)), false, false, $before_ids !== $after_ids);
    }

    // コメントの受付
    $items[] = service_draft_diff_item('コメントの受付', $options['comment'][$entry['comment']] ?? $entry['comment'], $options['comment'][$after['comment']] ?? $after['comment']);

    return $items;
}

/**
 * 差分の1項目を作成
 *
 * @param string    $name
 * @param string    $before
 * @param string    $after
 * @param bool      $multiline 行ごとの差分を作るか
 * @param bool      $html      行ごとの差分で、HTMLの段落の区切りでも行に分けるか
 * @param bool|null $changed   変わったか（null なら値を比べる）
 *
 * @return array
 */
function service_draft_diff_item($name, $before, $after, $multiline = false, $html = false, $changed = null)
{
    $before = str_replace(["\r\n", "\r"], "\n", (string)$before);
    $after  = str_replace(["\r\n", "\r"], "\n", (string)$after);

    if ($changed === null) {
        $changed = $before !== $after;
    }

    return [
        'name'    => $name,
        'changed' => $changed,
        'before'  => $before,
        'after'   => $after,
        'lines'   => $multiline && $changed ? service_draft_diff_lines($before, $after, $html) : null,
    ];
}

/**
 * 差分のために、文章を行に分ける
 *
 * HTMLは改行の無いことが多い（WYSIWYGエディタは段落の間に改行を入れない）ので、段落などの閉じタグと <br> の後でも区切る
 *
 * @param string $text
 * @param bool   $html
 *
 * @return array
 */
function service_draft_diff_split($text, $html)
{
    $text = str_replace(["\r\n", "\r"], "\n", (string)$text);

    if ($html) {
        $text = preg_replace('/(<\/(?:p|h[1-6]|li|div|tr|blockquote|ul|ol|table|thead|tbody|figure|figcaption|pre)>|<br\s*\/?>)(?!\n|$)/i', "$1\n", $text);
    }
    if ($text === '') {
        return [];
    }

    return explode("\n", $text);
}

/**
 * 2つの並びの差分を作成
 *
 * 最長共通部分列で、同じ・削除・追加の並びを返す（変わった部分は削除が先）。先頭と末尾の一致は先に除き、残りの組み合わせが $limit を超えるときは、残りをすべて削除して追加したものとする（メモリを使いすぎないため）
 *
 * @param array $before
 * @param array $after
 * @param int   $limit
 *
 * @return array ['type' => same・delete・insert, 'before' => $before の位置（insert は null）, 'after' => $after の位置（delete は null）] の配列
 */
function service_draft_diff_sequence($before, $after, $limit = 1000000)
{
    $before = array_values($before);
    $after  = array_values($after);
    $count1 = count($before);
    $count2 = count($after);

    // 先頭と末尾の一致
    $start = 0;
    while ($start < $count1 && $start < $count2 && $before[$start] === $after[$start]) {
        $start++;
    }
    $end = 0;
    while ($end < $count1 - $start && $end < $count2 - $start && $before[$count1 - 1 - $end] === $after[$count2 - 1 - $end]) {
        $end++;
    }

    $results = [];
    for ($i = 0; $i < $start; $i++) {
        $results[] = ['type' => 'same', 'before' => $i, 'after' => $i];
    }

    // 残りの部分
    $a = array_slice($before, $start, $count1 - $start - $end);
    $b = array_slice($after, $start, $count2 - $start - $end);
    $n = count($a);
    $m = count($b);

    if ($n * $m > $limit) {
        for ($i = 0; $i < $n; $i++) {
            $results[] = ['type' => 'delete', 'before' => $start + $i, 'after' => null];
        }
        for ($j = 0; $j < $m; $j++) {
            $results[] = ['type' => 'insert', 'before' => null, 'after' => $start + $j];
        }
    } else {
        // $lengths[$i][$j] は、$a の $i 以降と $b の $j 以降の、最長共通部分列の長さ
        $lengths = array_fill(0, $n + 1, array_fill(0, $m + 1, 0));
        for ($i = $n - 1; $i >= 0; $i--) {
            for ($j = $m - 1; $j >= 0; $j--) {
                $lengths[$i][$j] = $a[$i] === $b[$j] ? $lengths[$i + 1][$j + 1] + 1 : max($lengths[$i + 1][$j], $lengths[$i][$j + 1]);
            }
        }

        $i = 0;
        $j = 0;
        while ($i < $n && $j < $m) {
            if ($a[$i] === $b[$j]) {
                $results[] = ['type' => 'same', 'before' => $start + $i, 'after' => $start + $j];
                $i++;
                $j++;
            } elseif ($lengths[$i + 1][$j] >= $lengths[$i][$j + 1]) {
                $results[] = ['type' => 'delete', 'before' => $start + $i, 'after' => null];
                $i++;
            } else {
                $results[] = ['type' => 'insert', 'before' => null, 'after' => $start + $j];
                $j++;
            }
        }
        for (; $i < $n; $i++) {
            $results[] = ['type' => 'delete', 'before' => $start + $i, 'after' => null];
        }
        for (; $j < $m; $j++) {
            $results[] = ['type' => 'insert', 'before' => null, 'after' => $start + $j];
        }
    }

    for ($k = 0; $k < $end; $k++) {
        $results[] = ['type' => 'same', 'before' => $count1 - $end + $k, 'after' => $count2 - $end + $k];
    }

    return $results;
}

/**
 * 行ごとの差分を作成
 *
 * 変わった部分は、削除した行を先に、追加した行を後に並べ、組になる行（n番目の削除とn番目の追加）は文字ごとの差分を <del>・<ins> で示す。変わっていない行は、変わった行の前後 $context 行だけを残し、ほかは skip にまとめる。
 * 文字ごとの差分は、組の文字数の積の合計が $budget に収まるところまで作る（変わった行が多いときに重くならないように。超えた組は行ごと囲む）
 *
 * @param string $before
 * @param string $after
 * @param bool   $html    HTMLの段落の区切りでも行に分けるか
 * @param int    $context
 * @param int    $budget
 *
 * @return array ['type' => same・delete・insert, 'before' => 公開中の行番号, 'after' => 下書きの行番号, 'html' => 行の内容（エスケープ済み）] か ['type' => skip, 'count' => まとめた行数] の配列
 */
function service_draft_diff_lines($before, $after, $html = false, $context = 2, $budget = 2000000)
{
    $lines1 = service_draft_diff_split($before, $html);
    $lines2 = service_draft_diff_split($after, $html);
    $ops    = service_draft_diff_sequence($lines1, $lines2);

    $rows  = [];
    $index = 0;
    $total = count($ops);
    while ($index < $total) {
        if ($ops[$index]['type'] === 'same') {
            $rows[] = [
                'type'   => 'same',
                'before' => $ops[$index]['before'] + 1,
                'after'  => $ops[$index]['after'] + 1,
                'html'   => t($lines1[$ops[$index]['before']], true),
            ];
            $index++;

            continue;
        }

        // 変わった部分をまとめて取り出す
        $deletes = [];
        $inserts = [];
        while ($index < $total && $ops[$index]['type'] !== 'same') {
            if ($ops[$index]['type'] === 'delete') {
                $deletes[] = $ops[$index]['before'];
            } else {
                $inserts[] = $ops[$index]['after'];
            }
            $index++;
        }

        $delete_html = [];
        $insert_html = [];
        foreach ($deletes as $k => $line) {
            $cost = isset($inserts[$k]) ? mb_strlen($lines1[$line]) * mb_strlen($lines2[$inserts[$k]]) : null;
            if ($cost !== null && $cost <= $budget) {
                $budget -= $cost;

                list($delete_html[$k], $insert_html[$k]) = service_draft_diff_chars($lines1[$line], $lines2[$inserts[$k]]);
            } else {
                $delete_html[$k] = '<del>' . t($lines1[$line], true) . '</del>';
            }
        }
        foreach ($inserts as $k => $line) {
            if (!isset($insert_html[$k])) {
                $insert_html[$k] = '<ins>' . t($lines2[$line], true) . '</ins>';
            }
        }

        foreach ($deletes as $k => $line) {
            $rows[] = [
                'type'   => 'delete',
                'before' => $line + 1,
                'after'  => null,
                'html'   => $delete_html[$k],
            ];
        }
        foreach ($inserts as $k => $line) {
            $rows[] = [
                'type'   => 'insert',
                'before' => null,
                'after'  => $line + 1,
                'html'   => $insert_html[$k],
            ];
        }
    }

    // 変わった行の前後だけを残す
    $keeps = [];
    foreach ($rows as $key => $row) {
        if ($row['type'] !== 'same') {
            for ($k = $key - $context; $k <= $key + $context; $k++) {
                $keeps[$k] = true;
            }
        }
    }

    // 残さない行が続くところは「N行 変更なし」にまとめる（1行だけなら、まとめても短くならないのでそのまま出す）
    $results = [];
    $skips   = [];
    foreach ($rows as $key => $row) {
        if ($row['type'] === 'same' && !isset($keeps[$key])) {
            $skips[] = $row;

            continue;
        }
        $results = array_merge($results, service_draft_diff_skip($skips));
        $skips   = [];

        $results[] = $row;
    }
    $results = array_merge($results, service_draft_diff_skip($skips));

    return $results;
}

/**
 * 行ごとの差分で、変わっていない行をまとめる
 *
 * 2行以上なら1つの skip にし、1行だけならその行をそのまま返す
 *
 * @param array $rows
 *
 * @return array
 */
function service_draft_diff_skip($rows)
{
    if (count($rows) < 2) {
        return $rows;
    }

    return [
        [
            'type'  => 'skip',
            'count' => count($rows),
        ],
    ];
}

/**
 * 1行の中の、文字ごとの差分を作成
 *
 * @param string $before
 * @param string $after
 *
 * @return array [公開中の行（削除した文字を <del> で囲む）, 下書きの行（追加した文字を <ins> で囲む）]。どちらもエスケープ済み
 */
function service_draft_diff_chars($before, $after)
{
    $chars1 = $before === '' ? [] : mb_str_split($before);
    $chars2 = $after === '' ? [] : mb_str_split($after);

    $sides = [
        'before' => ['html' => '', 'type' => null, 'text' => '', 'chars' => $chars1, 'tag' => 'del'],
        'after'  => ['html' => '', 'type' => null, 'text' => '', 'chars' => $chars2, 'tag' => 'ins'],
    ];

    // 同じ種類が続く文字をまとめて、囲んでから足す
    $flush = function (&$side) {
        if ($side['text'] !== '') {
            $text = t($side['text'], true);

            $side['html'] .= $side['type'] === 'same' ? $text : '<' . $side['tag'] . '>' . $text . '</' . $side['tag'] . '>';
        }
        $side['text'] = '';
    };
    $append = function (&$side, $type, $char) use ($flush) {
        if ($side['type'] !== $type) {
            $flush($side);
            $side['type'] = $type;
        }
        $side['text'] .= $char;
    };

    foreach (service_draft_diff_sequence($chars1, $chars2) as $op) {
        if ($op['type'] === 'same') {
            $append($sides['before'], 'same', $chars1[$op['before']]);
            $append($sides['after'], 'same', $chars2[$op['after']]);
        } elseif ($op['type'] === 'delete') {
            $append($sides['before'], 'change', $chars1[$op['before']]);
        } else {
            $append($sides['after'], 'change', $chars2[$op['after']]);
        }
    }
    $flush($sides['before']);
    $flush($sides['after']);

    return [$sides['before']['html'], $sides['after']['html']];
}
