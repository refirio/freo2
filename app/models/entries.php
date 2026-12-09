<?php

import('app/services/storage.php');
import('libs/modules/validator.php');

/**
 * エントリーの取得
 *
 * @param array $queries
 * @param array $options
 *
 * @return array
 */
function select_entries($queries, $options = [])
{
    $queries = db_placeholder($queries);
    $options = [
        'associate' => isset($options['associate']) ? $options['associate'] : false,
    ];

    if ($options['associate'] === true) {
        // 関連するデータを取得
        if (!isset($queries['select'])) {
            $queries['select'] = 'entries.*, '
                               . 'types.id AS type_id, '
                               . 'types.code AS type_code, '
                               . 'types.name AS type_name, '
                               . 'types.sort AS type_sort';
        }

        $queries['from'] = DATABASE_PREFIX . 'entries AS entries '
                         . 'LEFT JOIN ' . DATABASE_PREFIX . 'types AS types ON entries.type_id = types.id';

        // 削除済みデータは取得しない
        if (!isset($queries['where'])) {
            $queries['where'] = 'TRUE';
        }
        $queries['where'] = 'entries.deleted IS NULL AND (' . $queries['where'] . ')';
    } else {
        // エントリーを取得
        $queries['from'] = DATABASE_PREFIX . 'entries';

        // 削除済みデータは取得しない
        if (!isset($queries['where'])) {
            $queries['where'] = 'TRUE';
        }
        $queries['where'] = 'deleted IS NULL AND (' . $queries['where'] . ')';
    }

    // データを取得
    $results = db_select($queries);

    // 関連するデータを取得
    if ($options['associate'] === true) {
        $id_columns = array_column($results, 'id');

        if (!empty($id_columns)) {
            // フィールドを取得
            $fields = app_dataset(
                'field_sets.entry_id', $id_columns,
                'entry_id.field_id', 'text'
            );

            // カテゴリーを取得
            $categories = app_dataset(
                'category_sets.entry_id', $id_columns,
                'entry_id', null
            );

            // 属性を取得
            $attributes = app_dataset(
                'attribute_sets.entry_id', $id_columns,
                'entry_id', null
            );

            // タグを取得（タグの並び順）
            $tags = app_dataset(
                'tag_sets.entry_id', $id_columns,
                'entry_id', null
            );

            // 関連するデータを結合
            for ($i = 0; $i < count($results); $i++) {
                if (!isset($fields[$results[$i]['id']])) {
                    $fields[$results[$i]['id']] = [];
                }
                if (!isset($categories[$results[$i]['id']])) {
                    $categories[$results[$i]['id']] = [];
                }
                if (!isset($attributes[$results[$i]['id']])) {
                    $attributes[$results[$i]['id']] = [];
                }
                if (!isset($tags[$results[$i]['id']])) {
                    $tags[$results[$i]['id']] = [];
                }
                $results[$i]['field_sets']     = $fields[$results[$i]['id']];
                $results[$i]['category_sets']  = $categories[$results[$i]['id']];
                $results[$i]['attribute_sets'] = $attributes[$results[$i]['id']];
                $results[$i]['tag_sets']       = $tags[$results[$i]['id']];
            }
        }
    }

    return $results;
}

/**
 * エントリーの登録
 *
 * @param array $queries
 * @param array $options
 *
 * @return resource
 */
function insert_entries($queries, $options = [])
{
    $queries = db_placeholder($queries);
    $options = [
        'field_sets'     => isset($options['field_sets'])     ? $options['field_sets']     : null,
        'category_sets'  => isset($options['category_sets'])  ? $options['category_sets']  : null,
        'attribute_sets' => isset($options['attribute_sets']) ? $options['attribute_sets'] : null,
        'tag_sets'       => isset($options['tag_sets'])       ? $options['tag_sets']       : null,
        'files'          => isset($options['files'])          ? $options['files']          : [],
        'picture_files'  => isset($options['picture_files'])  ? $options['picture_files']  : [],
    ];

    // 初期値を取得
    $defaults = model('default_entries');

    if (isset($queries['values']['created'])) {
        if ($queries['values']['created'] === false) {
            unset($queries['values']['created']);
        }
    } else {
        $queries['values']['created'] = $defaults['created'];
    }
    if (isset($queries['values']['modified'])) {
        if ($queries['values']['modified'] === false) {
            unset($queries['values']['modified']);
        }
    } else {
        $queries['values']['modified'] = $defaults['modified'];
    }

    // データを登録
    $queries['insert_into'] = DATABASE_PREFIX . 'entries';

    $resource = db_insert($queries);
    if (!$resource) {
        return $resource;
    }

    // IDを取得
    $entry_id = db_last_insert_id();

    if (isset($options['field_sets'])) {
        // 関連するフィールドを更新
        model('set_field_entries', $entry_id, $options['field_sets']);
    }

    if (isset($options['category_sets'])) {
        // 関連するカテゴリーを更新
        model('set_category_entries', $entry_id, $options['category_sets']);
    }

    if (isset($options['attribute_sets'])) {
        // 関連する属性を更新
        model('set_attribute_entries', $entry_id, $options['attribute_sets']);
    }

    if (isset($options['tag_sets'])) {
        // 関連するタグを更新
        model('set_tag_entries', $entry_id, $options['tag_sets']);
    }

    if (!empty($options['files'])) {
        // 関連するファイルを更新
        model('set_file_entries', $entry_id, $options['files'], $options['picture_files']);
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
function update_entries($queries, $options = [])
{
    $queries = db_placeholder($queries);
    $options = [
        'id'             => isset($options['id'])             ? $options['id']             : null,
        'field_sets'     => isset($options['field_sets'])     ? $options['field_sets']     : null,
        'category_sets'  => isset($options['category_sets'])  ? $options['category_sets']  : null,
        'attribute_sets' => isset($options['attribute_sets']) ? $options['attribute_sets'] : null,
        'tag_sets'       => isset($options['tag_sets'])       ? $options['tag_sets']       : null,
        'files'          => isset($options['files'])          ? $options['files']          : [],
        'picture_files'  => isset($options['picture_files'])  ? $options['picture_files']  : [],
    ];

    // 初期値を取得
    $defaults = model('default_entries');

    if (isset($queries['set']['modified'])) {
        if ($queries['set']['modified'] === false) {
            unset($queries['set']['modified']);
        }
    } else {
        $queries['set']['modified'] = $defaults['modified'];
    }

    // データを編集
    $queries['update'] = DATABASE_PREFIX . 'entries';

    $resource = db_update($queries);
    if (!$resource) {
        return $resource;
    }

    // IDを取得
    $id = $options['id'];

    if (isset($options['field_sets']) && $id) {
        // 関連するフィールドを更新
        model('set_field_entries', $id, $options['field_sets']);
    }

    if (isset($options['category_sets']) && $id) {
        // 関連するカテゴリーを更新
        model('set_category_entries', $id, $options['category_sets']);
    }

    if (isset($options['attribute_sets']) && $id) {
        // 関連する属性を更新
        model('set_attribute_entries', $id, $options['attribute_sets']);
    }

    if (isset($options['tag_sets']) && $id) {
        // 関連するタグを更新
        model('set_tag_entries', $id, $options['tag_sets']);
    }

    if (!empty($options['files'])) {
        // 関連するファイルを更新
        model('set_file_entries', $id, $options['files'], $options['picture_files']);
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
function delete_entries($queries, $options = [])
{
    $queries = db_placeholder($queries);
    $options = [
        'softdelete' => isset($options['softdelete']) ? $options['softdelete'] : true,
        'field'      => isset($options['field'])      ? $options['field']      : true,
        'category'   => isset($options['category'])   ? $options['category']   : true,
        'attribute'  => isset($options['attribute'])  ? $options['attribute']  : true,
        'tag'        => isset($options['tag'])        ? $options['tag']        : true,
        'file'       => isset($options['file'])       ? $options['file']       : true,
    ];

    // 削除するデータのIDを取得
    $entries = db_select([
        'select' => 'id',
        'from'   => DATABASE_PREFIX . 'entries AS entries',
        'where'  => isset($queries['where']) ? $queries['where'] : '',
        'limit'  => isset($queries['limit']) ? $queries['limit'] : '',
    ]);

    $ids = [];
    foreach ($entries as $entry) {
        $ids[] = intval($entry['id']);
    }

    // 削除する関連データのIDを取得
    $fields = model('select_fields', [
        'select' => 'id',
        'where'  => 'kind = ' . db_escape('image') . ' OR kind = ' . db_escape('file'),
    ]);
    if (empty($fields)) {
        $field_ids = [0];
    } else {
        $field_ids = array_column($fields, 'id');
    }

    if ($options['softdelete'] === true) {
        // データを編集
        $resource = db_update([
            'update' => DATABASE_PREFIX . 'entries AS entries',
            'set'    => [
                'deleted' => localdate('Y-m-d H:i:s'),
                'code'    => ['CONCAT(\'DELETED ' . localdate('YmdHis') . ' \', code)'],
            ],
            'where'  => isset($queries['where']) ? $queries['where'] : '',
            'limit'  => isset($queries['limit']) ? $queries['limit'] : '',
        ]);
        if (!$resource) {
            return $resource;
        }
    } else {
        // データを削除
        $resource = db_delete([
            'delete_from' => DATABASE_PREFIX . 'entries',
            'where'       => isset($queries['where']) ? $queries['where'] : '',
            'limit'       => isset($queries['limit']) ? $queries['limit'] : '',
        ]);
        if (!$resource) {
            return $resource;
        }
    }

    if ($options['field'] === true && !empty($ids)) {
        // 関連するフィールドを削除
        $resource = model('delete_field_sets', [
            'where' => 'entry_id IN(' . implode(',', array_map('db_escape', $ids)) . ')',
        ]);
        if (!$resource) {
            return $resource;
        }
    }

    if ($options['category'] === true && !empty($ids)) {
        // 関連するカテゴリーを削除
        $resource = model('delete_category_sets', [
            'where' => 'entry_id IN(' . implode(',', array_map('db_escape', $ids)) . ')',
        ]);
        if (!$resource) {
            return $resource;
        }
    }

    if ($options['attribute'] === true && !empty($ids)) {
        // 関連する属性を削除
        $resource = model('delete_attribute_sets', [
            'where' => 'entry_id IN(' . implode(',', array_map('db_escape', $ids)) . ')',
        ]);
        if (!$resource) {
            return $resource;
        }
    }

    if ($options['tag'] === true && !empty($ids)) {
        // 関連するタグを削除
        $resource = model('delete_tag_sets', [
            'where' => 'entry_id IN(' . implode(',', array_map('db_escape', $ids)) . ')',
        ]);
        if (!$resource) {
            return $resource;
        }
    }

    if ($options['file'] === true) {
        // 関連するファイルを削除
        foreach ($ids as $id) {
            service_storage_remove($GLOBALS['config']['file_target']['entry'] . $id . '/');

            foreach ($field_ids as $field_id) {
                service_storage_remove($GLOBALS['config']['file_target']['field'] . $id . '_' . $field_id . '/');
            }
        }
    }

    return $resource;
}

/**
 * エントリーの正規化
 *
 * @param array $queries
 * @param array $options
 *
 * @return array
 */
function normalize_entries($queries, $options = [])
{
    // 公開開始日時
    if (isset($queries['public_begin'])) {
        if (!empty($queries['public_begin'])) {
            $queries['public_begin'] .= ':00';
        }
        $queries['public_begin'] = mb_convert_kana($queries['public_begin'], 'a', MAIN_INTERNAL_ENCODING);
    }

    // 公開終了日時
    if (isset($queries['public_end'])) {
        if (!empty($queries['public_end'])) {
            $queries['public_end'] .= ':00';
        }
        $queries['public_end'] = mb_convert_kana($queries['public_end'], 'a', MAIN_INTERNAL_ENCODING);
    }

    // 日時
    if (isset($queries['datetime'])) {
        if (!empty($queries['datetime'])) {
            $queries['datetime'] .= ':00';
        }
        $queries['datetime'] = mb_convert_kana($queries['datetime'], 'a', MAIN_INTERNAL_ENCODING);
    }

    // フィールド
    if (isset($queries['field_sets'])) {
        foreach ($queries['field_sets'] as $key => $value) {
            $queries['field_sets'][$key] = is_array($value) ? implode("\n", $value) : $value;
        }
    }

    // 並び順
    if (isset($queries['sort'])) {
        $queries['sort'] = mb_convert_kana($queries['sort'], 'n', MAIN_INTERNAL_ENCODING);
    } else {
        if (!$queries['id']) {
            $entries = db_select([
                'select' => 'MAX(sort) AS sort',
                'from'   => DATABASE_PREFIX . 'entries',
                'where'  => 'deleted IS NULL',
            ]);
            $queries['sort'] = $entries[0]['sort'] + 1;
        }
    }

    return $queries;
}

/**
 * エントリーの検証
 *
 * @param array $queries
 * @param array $options
 *
 * @return array
 */
function validate_entries($queries, $options = [])
{
    $options = [
        'duplicate' => isset($options['duplicate']) ? $options['duplicate'] : true,
    ];

    $messages = [];

    // 外部キー 型
    if (isset($queries['type_id'])) {
        if (!validator_required($queries['type_id'])) {
            $messages['type_id'] = '型が入力されていません。';
        }
    }

    // 承認
    if (isset($queries['approved'])) {
        if (!validator_boolean($queries['approved'])) {
            $messages['approved'] = '承認の書式が不正です。';
        }
    }

    // 公開
    if (isset($queries['public'])) {
        if (!validator_list($queries['public'], $GLOBALS['config']['option']['entry']['public'])) {
            $messages['public'] = '公開の値が不正です。';
        }
    }

    // 公開開始日時
    if (isset($queries['public_begin'])) {
        if (!validator_required($queries['public_begin'])) {
        } elseif (!validator_datetime($queries['public_begin'])) {
            $messages['public_begin'] = '公開開始日時の値が不正です。';
        }
    }

    // 公開終了日時
    if (isset($queries['public_end'])) {
        if (!validator_required($queries['public_end'])) {
        } elseif (!validator_datetime($queries['public_end'])) {
            $messages['public_end'] = '公開終了日時の値が不正です。';
        }
    }

    // パスワード
    if (isset($queries['password'])) {
        if (!validator_required($queries['password'])) {
        } elseif (!validator_regexp($queries['password'], '^[\w\-\/]+$')) {
            $messages['password'] = 'パスワードは半角英数字で入力してください。';
        } elseif (!validator_between($queries['password'], 1, 20)) {
            $messages['password'] = 'パスワードは1文字以上20文字以内で入力してください。';
        }
    }

    // 日時
    if (isset($queries['datetime'])) {
        if (!validator_required($queries['datetime'])) {
            $messages['datetime'] = '日時が入力されていません。';
        } elseif (!validator_datetime($queries['datetime'])) {
            $messages['datetime'] = '日時の値が不正です。';
        }
    }

    // コード
    if (isset($queries['code'])) {
        if (!validator_required($queries['code'])) {
            $messages['code'] = 'コードが入力されていません。';
        } elseif (!validator_regexp($queries['code'], '^[\w\-\/]+$')) {
            $messages['code'] = 'コードは半角英数字で入力してください。';
        } elseif (!validator_regexp($queries['code'], '^[\w\-]+(\/[\w\-]+)*$')) {
            // スラッシュはページの階層に使うため、先頭・末尾と連続を許可しない
            $messages['code'] = 'コードの先頭と末尾に「/」は使えません。また、「/」を連続して使うことはできません。';
        } elseif (!validator_between($queries['code'], 1, 80)) {
            $messages['code'] = 'コードは1文字以上80文字以内で入力してください。';
        } elseif ($options['duplicate'] === true) {
            if (empty($queries['id'])) {
                $entries = db_select([
                    'select' => 'id',
                    'from'   => DATABASE_PREFIX . 'entries',
                    'where'  => [
                        'type_id = :type_id AND deleted IS NULL AND code = :code',
                        [
                            'type_id' => $queries['type_id'],
                            'code'    => $queries['code'],
                        ],
                    ],
                ]);
            } else {
                $entries = db_select([
                    'select' => 'id',
                    'from'   => DATABASE_PREFIX . 'entries',
                    'where'  => [
                        'type_id = :type_id AND id != :id AND deleted IS NULL AND code = :code',
                        [
                            'type_id' => $queries['type_id'],
                            'id'      => $queries['id'],
                            'code'    => $queries['code'],
                        ],
                    ],
                ]);
            }
            if (!empty($entries)) {
                $messages['code'] = '入力されたコードはすでに使用されています。';
            }
        }
    }

    // タイトル
    if (isset($queries['title'])) {
        if (!validator_required($queries['title'])) {
            $messages['title'] = 'タイトルが入力されていません。';
        } elseif (!validator_max_length($queries['title'], 100)) {
            $messages['title'] = 'タイトルは100文字以内で入力してください。';
        }
    }

    // 本文
    if (isset($queries['text'])) {
        if (!validator_required($queries['text'])) {
        } elseif (!validator_max_length($queries['text'], 50000)) {
            $messages['text'] = '本文は50000文字以内で入力してください。';
        }
    }

    // 本文形式
    if (isset($queries['text_type'])) {
        if (!validator_list($queries['text_type'], $GLOBALS['config']['option']['entry']['text_type'])) {
            $messages['text_type'] = '本文形式の値が不正です。';
        }
    }

    // フィールド
    if (isset($queries['field_sets'])) {
        // フィールドを取得
        $fields = model('select_fields', [
            'where'    => [
                'type_id = :type_id',
                [
                    'type_id' => $queries['type_id'],
                ],
            ],
            'order_by' => 'sort, id',
        ]);

        // フィールドを検証
        foreach ($fields as $field) {
            if (isset($queries['field_sets'][$field['id']])) {
                if ($field['validation'] === 'required' && !validator_required($queries['field_sets'][$field['id']])) {
                    $messages['field_sets_' . $field['id']] = $field['name'] . 'が入力されていません。';
                } elseif ($field['kind'] === 'number' && $queries['field_sets'][$field['id']] !== '' && !validator_decimal($queries['field_sets'][$field['id']])) {
                    $messages['field_sets_' . $field['id']] = $field['name'] . 'は数値で入力してください。';
                } elseif ($field['kind'] === 'alphabet' && $queries['field_sets'][$field['id']] !== '' && !validator_alpha_dash($queries['field_sets'][$field['id']])) {
                    $messages['field_sets_' . $field['id']] = $field['name'] . 'は英数字で入力してください。';
                } elseif (($field['kind'] === 'text' || $field['kind'] === 'number' || $field['kind'] === 'alphabet') && !validator_max_length($queries['field_sets'][$field['id']], 100)) {
                    $messages['field_sets_' . $field['id']] = $field['name'] . 'は100文字以内で入力してください。';
                } elseif (($field['kind'] === 'textarea') && !validator_max_length($queries['field_sets'][$field['id']], 2000)) {
                    $messages['field_sets_' . $field['id']] = $field['name'] . 'は2000文字以内で入力してください。';
                } elseif (($field['kind'] === 'select' || $field['kind'] === 'radio' || $field['kind'] === 'checkbox') && $queries['field_sets'][$field['id']] && !validator_list(explode("\n", $queries['field_sets'][$field['id']]), array_fill_keys(explode("\n", $field['choices']), 1))) {
                    $messages['field_sets_' . $field['id']] = $field['name'] . 'の値が不正です。';
                } elseif (!validator_max_length($queries['field_sets'][$field['id']], 5000)) {
                    $messages['field_sets_' . $field['id']] = $field['name'] . 'は5000文字以内で入力してください。';
                }
            }
        }
    }

    // コメントの受付
    if (isset($queries['comment'])) {
        if (!validator_list($queries['comment'], $GLOBALS['config']['option']['entry']['comment'])) {
            $messages['comment'] = 'コメントの受付の値が不正です。';
        }
    }

    // 並び順
    if (isset($queries['sort'])) {
        if (!validator_required($queries['sort'])) {
            $messages['sort'] = '並び順が入力されていません。';
        } elseif (!validator_numeric($queries['sort'])) {
            $messages['sort'] = '並び順は半角数字で入力してください。';
        } elseif (!validator_max_length($queries['sort'], 5)) {
            $messages['sort'] = '並び順は5桁以内で入力してください。';
        }
    }

    return $messages;
}

/**
 * エントリーの絞り込み
 *
 * 公開側では published を true にする。パスワード認証の記事は、認証済みのものだけ本文を照合する（伏せている本文を、検索で探れないようにする）
 *
 * @param array $queries
 * @param array $options
 *
 * @return array
 */
function filter_entries($queries, $options = [])
{
    $options = [
        'associate' => isset($options['associate']) ? $options['associate'] : false,
        'published' => isset($options['published']) ? $options['published'] : false,
    ];

    if ($options['associate'] === true) {
        $wheres = [];
        $pagers = [];

        // 本文の照合を許すエントリー（公開側では、パスワード認証の記事は認証済みのものだけ）
        if ($options['published'] === true) {
            $password_ids = [];
            if (isset($_SESSION['entry_passwords']) && is_array($_SESSION['entry_passwords'])) {
                foreach ($_SESSION['entry_passwords'] as $password_id => $password_value) {
                    if ($password_value) {
                        $password_ids[] = intval($password_id);
                    }
                }
            }
            $text_target = 'entries.public != ' . db_escape('password');
            if (!empty($password_ids)) {
                $text_target .= ' OR entries.id IN(' . implode(',', $password_ids) . ')';
            }
        } else {
            $text_target = null;
        }
        $text_like = function ($value) use ($text_target) {
            if ($text_target === null) {
                return app_like('entries.text', $value);
            }

            return '(' . app_like('entries.text', $value) . ' AND (' . $text_target . '))';
        };

        // 型を取得
        if (isset($queries['type_id'])) {
            if ($queries['type_id'] !== '') {
                $wheres[] = 'entries.type_id = ' . db_escape($queries['type_id']);
                $pagers[] = 'type_id=' . rawurlencode($queries['type_id']);
            }
        }

        // 公開を取得
        if (isset($queries['public'])) {
            if ($queries['public'] !== '') {
                $wheres[] = 'entries.public = ' . db_escape($queries['public']);
                $pagers[] = 'public=' . rawurlencode($queries['public']);
            }
        }

        // 日時を取得
        if (isset($queries['datetime'])) {
            if ($queries['datetime'] !== '') {
                $wheres[] = 'entries.datetime = ' . db_escape($queries['datetime']);
                $pagers[] = 'datetime=' . rawurlencode($queries['datetime']);
            }
        }

        // 日時の範囲を取得（日付だけなら、始まりはその日の0時から、終わりはその日の終わりまで。形の違う値は使わない）
        foreach (['datetime_begin' => '>=', 'datetime_end' => '<='] as $datetime_key => $datetime_operator) {
            if (isset($queries[$datetime_key]) && is_string($queries[$datetime_key]) && $queries[$datetime_key] !== '') {
                if (preg_match('/^(\d{4})-(\d{2})-(\d{2})(?:[ T](\d{2}):(\d{2})(?::(\d{2}))?)?$/', $queries[$datetime_key], $matches) && checkdate(intval($matches[2]), intval($matches[3]), intval($matches[1]))) {
                    $end    = $datetime_key === 'datetime_end';
                    $hour   = isset($matches[4]) ? $matches[4] : ($end ? '23' : '00');
                    $minute = isset($matches[5]) ? $matches[5] : ($end ? '59' : '00');
                    $second = isset($matches[6]) ? $matches[6] : ($end ? '59' : '00');

                    if ($hour <= 23 && $minute <= 59 && $second <= 59) {
                        $wheres[] = 'entries.datetime ' . $datetime_operator . ' ' . db_escape($matches[1] . '-' . $matches[2] . '-' . $matches[3] . ' ' . $hour . ':' . $minute . ':' . $second);
                        $pagers[] = $datetime_key . '=' . rawurlencode($queries[$datetime_key]);
                    }
                }
            }
        }

        // タイトルを取得
        if (isset($queries['title']) && is_string($queries['title'])) {
            if ($queries['title'] !== '') {
                $wheres[] = app_like('entries.title', $queries['title']);
                $pagers[] = 'title=' . rawurlencode($queries['title']);
            }
        }

        // 本文を取得
        if (isset($queries['text']) && is_string($queries['text'])) {
            if ($queries['text'] !== '') {
                $wheres[] = $text_like($queries['text']);
                $pagers[] = 'text=' . rawurlencode($queries['text']);
            }
        }

        // フィールドを取得
        if (isset($queries['field_sets'])) {
            if (is_array($queries['field_sets']) && !empty($queries['field_sets'])) {
                $field_ids = [];
                foreach ($queries['field_sets'] as $field_set) {
                    if (!is_scalar($field_set)) {
                        continue;
                    }
                    $field_ids[] = intval($field_set);
                    $pagers[]    = 'field_sets[]=' . rawurlencode($field_set);
                }
                $wheres[] = 'EXISTS(SELECT 1 FROM ' . DATABASE_PREFIX . 'field_sets AS field_sets WHERE field_sets.entry_id = entries.id AND field_sets.field_id IN(' . (empty($field_ids) ? 0 : implode(',', array_unique($field_ids))) . '))';
            }
        }

        // カテゴリーを取得
        if (isset($queries['category_sets'])) {
            if (is_array($queries['category_sets']) && !empty($queries['category_sets'])) {
                $category_ids = [];
                foreach ($queries['category_sets'] as $category_set) {
                    if (!is_scalar($category_set)) {
                        continue;
                    }
                    $category_ids[] = intval($category_set);
                    $pagers[]       = 'category_sets[]=' . rawurlencode($category_set);
                }

                // 子孫のカテゴリーの記事も当てる
                $category_ids = model('descendant_categories', $category_ids);

                $wheres[] = 'EXISTS(SELECT 1 FROM ' . DATABASE_PREFIX . 'category_sets AS category_sets WHERE category_sets.entry_id = entries.id AND category_sets.category_id IN(' . (empty($category_ids) ? 0 : implode(',', array_unique($category_ids))) . '))';
            }
        }

        // タグを取得
        if (isset($queries['tag_sets'])) {
            if (is_array($queries['tag_sets'])) {
                $tag_ids = [];
                foreach ($queries['tag_sets'] as $tag_set) {
                    if (is_scalar($tag_set) && preg_match('/^\d+$/', (string)$tag_set) && !in_array(intval($tag_set), $tag_ids, true)) {
                        $tag_ids[] = intval($tag_set);
                        $pagers[]  = 'tag_sets[]=' . intval($tag_set);
                    }
                }
                if (!empty($tag_ids)) {
                    $wheres[] = 'EXISTS(SELECT 1 FROM ' . DATABASE_PREFIX . 'tag_sets AS tag_sets WHERE tag_sets.entry_id = entries.id AND tag_sets.tag_id IN(' . implode(',', $tag_ids) . '))';
                }
            }
        }

        // 年月を取得
        if (isset($queries['archive'])) {
            if ($queries['archive'] !== '') {
                $wheres[] = 'DATE_FORMAT(entries.datetime, ' . db_escape('%Y-%m') . ') = ' . db_escape($queries['archive']);
                $pagers[] = 'archive=' . rawurlencode($queries['archive']);
            }
        }

        // キーワードを取得（半角・全角の空白で区切り、すべての語を含むものを探す）
        if (isset($queries['keyword']) && is_string($queries['keyword'])) {
            $words = preg_split('/[\s　]+/u', $queries['keyword'], -1, PREG_SPLIT_NO_EMPTY);
            if (!empty($words)) {
                foreach ($words as $word) {
                    $wheres[] = '(' . app_like('entries.title', $word) . ' OR ' . $text_like($word) . ')';
                }
                $pagers[] = 'keyword=' . rawurlencode($queries['keyword']);
            }
        }

        $results = [
            'where' => implode(' AND ', $wheres),
            'pager' => implode('&amp;', $pagers),
        ];
    } else {
        $results = [
            'where' => null,
            'pager' => null,
        ];
    }

    return $results;
}

/**
 * 関連するフィールドを更新
 *
 * @param int   $entry_id
 * @param array $field_sets
 *
 * @return void
 */
function set_field_entries($entry_id, $field_sets)
{
    // 対象を確認
    $fields = model('select_fields', [
        'select' => 'id',
        'where'  => 'kind != ' . db_escape('image') . ' AND kind != ' . db_escape('file'),
    ]);
    if (empty($fields)) {
        $field_ids = [0];
    } else {
        $field_ids = array_column($fields, 'id');
    }

    // 古いデータを削除
    $resource = model('delete_field_sets', [
        'where' => [
            'field_id IN(' . implode(',', $field_ids) . ') AND entry_id = :id',
            [
                'id' => $entry_id,
            ],
        ],
    ]);
    if (!$resource) {
        error('データを削除できません。');
    }

    // 新しいデータを登録
    foreach ($field_sets as $field_id => $text) {
        if ($text === '') {
            continue;
        }
        if (is_array($text)) {
            $text = implode("\n", $text);
        }
        $resource = model('insert_field_sets', [
            'values' => [
                'field_id' => $field_id,
                'entry_id' => $entry_id,
                'text'     => $text,
            ],
        ]);
        if (!$resource) {
            error('データを登録できません。');
        }
    }
}

/**
 * 関連するカテゴリーを更新
 *
 * @param int   $entry_id
 * @param array $category_sets
 *
 * @return void
 */
function set_category_entries($entry_id, $category_sets)
{
    // 古いデータを削除
    $resource = model('delete_category_sets', [
        'where' => [
            'entry_id = :id',
            [
                'id' => $entry_id,
            ],
        ],
    ]);
    if (!$resource) {
        error('データを削除できません。');
    }

    // 新しいデータを登録
    foreach ($category_sets as $category_id) {
        if (!$category_id) {
            continue;
        }

        $resource = model('insert_category_sets', [
            'values' => [
                'category_id' => $category_id,
                'entry_id'    => $entry_id,
            ],
        ]);
        if (!$resource) {
            error('データを登録できません。');
        }
    }
}

/**
 * 関連するタグを更新
 *
 * 渡したタグで置き換える（同じタグは1つにまとめ、数字でない値は使わない）
 *
 * @param int   $entry_id
 * @param array $tag_sets
 *
 * @return void
 */
function set_tag_entries($entry_id, $tag_sets)
{
    // 古いデータを削除
    $resource = model('delete_tag_sets', [
        'where' => [
            'entry_id = :id',
            [
                'id' => $entry_id,
            ],
        ],
    ]);
    if (!$resource) {
        error('データを削除できません。');
    }

    // 新しいデータを登録
    $tag_ids = [];
    foreach ((array)$tag_sets as $tag_id) {
        if (!is_scalar($tag_id) || !preg_match('/^\d+$/', (string)$tag_id) || intval($tag_id) === 0 || in_array(intval($tag_id), $tag_ids, true)) {
            continue;
        }
        $tag_ids[] = intval($tag_id);

        $resource = model('insert_tag_sets', [
            'values' => [
                'tag_id'   => intval($tag_id),
                'entry_id' => $entry_id,
            ],
        ]);
        if (!$resource) {
            error('データを登録できません。');
        }
    }
}

/**
 * 関連する属性を更新
 *
 * @param int   $entry_id
 * @param array $attribute_sets
 *
 * @return void
 */
function set_attribute_entries($entry_id, $attribute_sets)
{
    // 古いデータを削除
    $resource = model('delete_attribute_sets', [
        'where' => [
            'entry_id = :id',
            [
                'id' => $entry_id,
            ],
        ],
    ]);
    if (!$resource) {
        error('データを削除できません。');
    }

    // 新しいデータを登録
    foreach ($attribute_sets as $attribute_id) {
        $resource = model('insert_attribute_sets', [
            'values' => [
                'attribute_id' => $attribute_id,
                'entry_id'     => $entry_id,
            ],
        ]);
        if (!$resource) {
            error('データを登録できません。');
        }
    }
}

/**
 * ファイルを更新
 *
 * @param string $entry_id
 * @param array  $files
 * @param array  $picture_files
 *
 * @return void
 */
function set_file_entries($entry_id, $files, $picture_files)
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
                        remove_file_entries($GLOBALS['config']['file_target']['field'] . $key . '/' . $field_set['text']);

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
                $entries = db_select([
                    'select' => 'thumbnail',
                    'from'   => DATABASE_PREFIX . 'entries',
                    'where'  => [
                        'id = :id AND deleted IS NULL',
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
                    remove_file_entries($GLOBALS['config']['file_target']['entry'] . intval($entry_id) . '/' . $entry['thumbnail']);

                    $resource = db_update([
                        'update' => DATABASE_PREFIX . 'entries',
                        'set'    => [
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
    $entries = db_select([
        'select' => 'pictures',
        'from'   => DATABASE_PREFIX . 'entries',
        'where'  => [
            'id = :id AND deleted IS NULL',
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
                remove_file_entries($GLOBALS['config']['file_target']['entry'] . intval($entry_id) . '/' . $picture);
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

                    if (put_file_entries($directory . $filename, $data) === false) {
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

                if (put_file_entries($directory . $filename, $files[$file]) === false) {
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
                        $resource = db_update([
                            'update' => DATABASE_PREFIX . 'entries',
                            'set'    => [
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
    $resource = db_update([
        'update' => DATABASE_PREFIX . 'entries',
        'set'    => [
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
function put_file_entries($key, $file)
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
function remove_file_entries($key)
{
    $thumbnail = app_file_thumbnail($key);

    if (service_storage_exist($thumbnail)) {
        service_storage_remove($thumbnail);
    }

    return service_storage_remove($key);
}

/**
 * エントリーの表示用データ作成
 *
 * @param array $data
 *
 * @return array
 */
function view_entries($data)
{
    // 公開開始日時
    if (isset($data['public_begin'])) {
        if (preg_match('/^(\d\d\d\d\-\d\d\-\d\d \d\d:\d\d):\d\d$/', $data['public_begin'], $matches)) {
            $data['public_begin'] = $matches[1];
        }
    }

    // 公開終了日時
    if (isset($data['public_end'])) {
        if (preg_match('/^(\d\d\d\d\-\d\d\-\d\d \d\d:\d\d):\d\d$/', $data['public_end'], $matches)) {
            $data['public_end'] = $matches[1];
        }
    }

    // 日時
    if (isset($data['datetime'])) {
        if (preg_match('/^(\d\d\d\d\-\d\d\-\d\d \d\d:\d\d):\d\d$/', $data['datetime'], $matches)) {
            $data['datetime'] = $matches[1];
        }
    }

    return $data;
}

/**
 * エントリーの初期値
 *
 * @return array
 */
function default_entries()
{
    return [
        'id'             => null,
        'created'        => localdate('Y-m-d H:i:s'),
        'modified'       => localdate('Y-m-d H:i:s'),
        'deleted'        => null,
        'type_id'        => 0,
        'approved'       => 1,
        'public'         => 'all',
        'public_begin'   => null,
        'public_end'     => null,
        'password'       => null,
        'datetime'       => localdate('Y-m-d H:i'),
        'title'          => '',
        'code'           => '',
        'text'           => null,
        'text_type'      => 'wysiwyg',
        'pictures'       => null,
        'thumbnail'      => null,
        'comment'        => 'closed',
        'sort'           => null,
        'field_sets'     => [],
        'category_sets'  => [],
        'attribute_sets' => [],
        'tag_sets'       => [],
    ];
}
