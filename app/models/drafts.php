<?php

import('libs/modules/validator.php');

/**
 * 下書きの取得
 *
 * associate を付けると、元のエントリーのコードと型、保存したユーザーの名前も取得する
 *
 * @param array $queries
 * @param array $options
 *
 * @return array
 */
function select_drafts($queries, $options = [])
{
    $queries = db_placeholder($queries);
    $options = [
        'associate' => $options['associate'] ?? false,
    ];

    if ($options['associate'] === true) {
        // 関連するデータを取得
        if (!isset($queries['select'])) {
            $queries['select'] = 'drafts.*, '
                               . 'entries.code AS entry_code, '
                               . 'entries.title AS entry_title, '
                               . 'entries.modified AS entry_modified, '
                               . 'entries.public AS entry_public, '
                               . 'types.code AS type_code, '
                               . 'types.name AS type_name, '
                               . 'users.name AS user_name';
        }

        $queries['from'] = DATABASE_PREFIX . 'drafts AS drafts '
                         . 'INNER JOIN ' . DATABASE_PREFIX . 'entries AS entries ON drafts.entry_id = entries.id '
                         . 'LEFT JOIN ' . DATABASE_PREFIX . 'types AS types ON entries.type_id = types.id '
                         . 'LEFT JOIN ' . DATABASE_PREFIX . 'users AS users ON drafts.user_id = users.id';

        // 削除済みのエントリーの下書きは取得しない
        if (!isset($queries['where'])) {
            $queries['where'] = 'TRUE';
        }
        $queries['where'] = 'entries.deleted IS NULL AND (' . $queries['where'] . ')';
    } else {
        // 下書きを取得
        $queries['from'] = DATABASE_PREFIX . 'drafts';
    }

    // データを取得
    $results = db_select($queries);

    return $results;
}

/**
 * 下書きの登録
 *
 * @param array $queries
 * @param array $options
 *
 * @return resource
 */
function insert_drafts($queries, $options = [])
{
    $queries = db_placeholder($queries);

    // 初期値を取得
    $defaults = model('default_drafts');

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
    $queries['insert_into'] = DATABASE_PREFIX . 'drafts';

    $resource = db_insert($queries);
    if (!$resource) {
        return $resource;
    }

    return $resource;
}

/**
 * 下書きの編集
 *
 * @param array $queries
 * @param array $options
 *
 * @return resource
 */
function update_drafts($queries, $options = [])
{
    $queries = db_placeholder($queries);

    // 初期値を取得
    $defaults = model('default_drafts');

    if (isset($queries['set']['modified'])) {
        if ($queries['set']['modified'] === false) {
            unset($queries['set']['modified']);
        }
    } else {
        $queries['set']['modified'] = $defaults['modified'];
    }

    // データを編集
    $queries['update'] = DATABASE_PREFIX . 'drafts';

    $resource = db_update($queries);
    if (!$resource) {
        return $resource;
    }

    return $resource;
}

/**
 * 下書きの削除
 *
 * 反映・破棄した下書きは残す意味が無いので、物理削除する（deleted の列も持たない）
 *
 * @param array $queries
 * @param array $options
 *
 * @return resource
 */
function delete_drafts($queries, $options = [])
{
    $queries = db_placeholder($queries);

    // データを削除
    $resource = db_delete([
        'delete_from' => DATABASE_PREFIX . 'drafts',
        'where'       => $queries['where'] ?? '',
        'limit'       => $queries['limit'] ?? '',
    ]);
    if (!$resource) {
        return $resource;
    }

    return $resource;
}

/**
 * 下書きの正規化
 *
 * @param array $queries
 * @param array $options
 *
 * @return array
 */
function normalize_drafts($queries, $options = [])
{
    return $queries;
}

/**
 * 下書きの検証
 *
 * 内容（エントリーの項目）は、反映するときに validate_entries() で検証する（書きかけでも保存できるように）
 *
 * @param array $queries
 * @param array $options
 *
 * @return array
 */
function validate_drafts($queries, $options = [])
{
    $messages = [];

    // 外部キー エントリー
    if (isset($queries['entry_id'])) {
        if (!validator_required($queries['entry_id'])) {
            $messages['entry_id'] = 'エントリーが入力されていません。';
        } elseif (!validator_numeric($queries['entry_id'])) {
            $messages['entry_id'] = 'エントリーの値が不正です。';
        }
    }

    // 内容
    if (isset($queries['data'])) {
        if (!validator_required($queries['data'])) {
            $messages['data'] = '内容が入力されていません。';
        } elseif (!is_array(json_decode($queries['data'], true))) {
            $messages['data'] = '内容の書式が不正です。';
        }
    }

    return $messages;
}

/**
 * 下書きの初期値
 *
 * @return array
 */
function default_drafts()
{
    return [
        'id'       => null,
        'created'  => localdate('Y-m-d H:i:s'),
        'modified' => localdate('Y-m-d H:i:s'),
        'entry_id' => 0,
        'user_id'  => null,
        'base'     => null,
        'data'     => '',
    ];
}
