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
