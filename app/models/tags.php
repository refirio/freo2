<?php

import('libs/modules/validator.php');

/**
 * タグの取得
 *
 * @param array $queries
 * @param array $options
 *
 * @return array
 */
function select_tags($queries, $options = [])
{
    $queries = db_placeholder($queries);

    // タグを取得（型を持たないので、関連するデータは無い）
    $queries['from'] = DATABASE_PREFIX . 'tags AS tags';

    // 削除済みデータは取得しない
    if (!isset($queries['where'])) {
        $queries['where'] = 'TRUE';
    }
    $queries['where'] = 'tags.deleted IS NULL AND (' . $queries['where'] . ')';

    // データを取得
    $results = db_select($queries);

    return $results;
}

/**
 * タグの登録
 *
 * @param array $queries
 * @param array $options
 *
 * @return resource
 */
function insert_tags($queries, $options = [])
{
    $queries = db_placeholder($queries);

    // 初期値を取得
    $defaults = model('default_tags');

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
    $queries['insert_into'] = DATABASE_PREFIX . 'tags';

    $resource = db_insert($queries);
    if (!$resource) {
        return $resource;
    }

    return $resource;
}

/**
 * タグの編集
 *
 * @param array $queries
 * @param array $options
 *
 * @return resource
 */
function update_tags($queries, $options = [])
{
    $queries = db_placeholder($queries);

    // 初期値を取得
    $defaults = model('default_tags');

    if (isset($queries['set']['modified'])) {
        if ($queries['set']['modified'] === false) {
            unset($queries['set']['modified']);
        }
    } else {
        $queries['set']['modified'] = $defaults['modified'];
    }

    // データを編集
    $queries['update'] = DATABASE_PREFIX . 'tags';

    $resource = db_update($queries);
    if (!$resource) {
        return $resource;
    }

    return $resource;
}

/**
 * タグの削除
 *
 * @param array $queries
 * @param array $options
 *
 * @return resource
 */
function delete_tags($queries, $options = [])
{
    $queries = db_placeholder($queries);
    $options = [
        'softdelete' => isset($options['softdelete']) ? $options['softdelete'] : true,
        'tag'        => isset($options['tag'])        ? $options['tag']        : true,
    ];

    // 削除するデータのIDを取得
    $tags = db_select([
        'select' => 'id',
        'from'   => DATABASE_PREFIX . 'tags AS tags',
        'where'  => isset($queries['where']) ? $queries['where'] : '',
        'limit'  => isset($queries['limit']) ? $queries['limit'] : '',
    ]);

    $ids = [];
    foreach ($tags as $tag) {
        $ids[] = intval($tag['id']);
    }

    if ($options['tag'] === true && !empty($ids)) {
        // 関連するデータを削除
        $resource = model('delete_tag_sets', [
            'where' => 'tag_id IN(' . implode(',', array_map('db_escape', $ids)) . ')',
        ]);
        if (!$resource) {
            return $resource;
        }
    }

    if ($options['softdelete'] === true) {
        // データを編集
        $resource = db_update([
            'update' => DATABASE_PREFIX . 'tags AS tags',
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
            'delete_from' => DATABASE_PREFIX . 'tags',
            'where'       => isset($queries['where']) ? $queries['where'] : '',
            'limit'       => isset($queries['limit']) ? $queries['limit'] : '',
        ]);
        if (!$resource) {
            return $resource;
        }
    }

    return $resource;
}

/**
 * タグの正規化
 *
 * @param array $queries
 * @param array $options
 *
 * @return array
 */
function normalize_tags($queries, $options = [])
{
    // 並び順
    if (isset($queries['sort'])) {
        $queries['sort'] = mb_convert_kana($queries['sort'], 'n', MAIN_INTERNAL_ENCODING);
    } else {
        if (empty($queries['id'])) {
            $tags = db_select([
                'select' => 'MAX(sort) AS sort',
                'from'   => DATABASE_PREFIX . 'tags',
                'where'  => 'deleted IS NULL',
            ]);
            $queries['sort'] = $tags[0]['sort'] + 1;
        }
    }

    return $queries;
}

/**
 * タグの検証
 *
 * コードと名前は、型を問わずにほかのタグと重ならないこと（タグは型で分けないため）
 *
 * @param array $queries
 * @param array $options
 *
 * @return array
 */
function validate_tags($queries, $options = [])
{
    $options = [
        'duplicate' => isset($options['duplicate']) ? $options['duplicate'] : true,
    ];

    $messages = [];

    // コード
    if (isset($queries['code'])) {
        if (!validator_required($queries['code'])) {
            $messages['code'] = 'コードが入力されていません。';
        } elseif (!validator_alpha_dash($queries['code'])) {
            $messages['code'] = 'コードは半角英数字で入力してください。';
        } elseif (!validator_between($queries['code'], 2, 80)) {
            $messages['code'] = 'コードは2文字以上80文字以内で入力してください。';
        } elseif ($options['duplicate'] === true && duplicate_tags('code', $queries['code'], isset($queries['id']) ? $queries['id'] : null)) {
            $messages['code'] = '入力されたコードはすでに使用されています。';
        }
    }

    // 名前
    if (isset($queries['name'])) {
        if (!validator_required($queries['name'])) {
            $messages['name'] = '名前が入力されていません。';
        } elseif (!validator_max_length($queries['name'], 20)) {
            $messages['name'] = '名前は20文字以内で入力してください。';
        } elseif ($options['duplicate'] === true && duplicate_tags('name', $queries['name'], isset($queries['id']) ? $queries['id'] : null)) {
            $messages['name'] = '入力された名前はすでに使用されています。';
        }
    }

    // メモ
    if (isset($queries['memo'])) {
        if (!validator_required($queries['memo'])) {
        } elseif (!validator_max_length($queries['memo'], 5000)) {
            $messages['memo'] = 'メモは5000文字以内で入力してください。';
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
 * タグの重複の確認
 *
 * 削除済みのタグと、編集中のタグ自身は除く
 *
 * @param string          $column code か name
 * @param string          $value
 * @param int|string|null $id     編集中のタグのID（新規なら null か空）
 *
 * @return bool 重複していれば true
 */
function duplicate_tags($column, $value, $id)
{
    $where = 'deleted IS NULL AND ' . ($column === 'name' ? 'name' : 'code') . ' = :value';
    $holders = [
        'value' => $value,
    ];
    if (!empty($id)) {
        $where .= ' AND id != :id';
        $holders['id'] = $id;
    }

    $tags = db_select([
        'select' => 'id',
        'from'   => DATABASE_PREFIX . 'tags',
        'where'  => [
            $where,
            $holders,
        ],
    ]);

    return !empty($tags);
}

/**
 * タグの初期値
 *
 * @return array
 */
function default_tags()
{
    return [
        'id'       => null,
        'created'  => localdate('Y-m-d H:i:s'),
        'modified' => localdate('Y-m-d H:i:s'),
        'deleted'  => null,
        'code'     => '',
        'name'     => '',
        'memo'     => null,
        'sort'     => 0,
    ];
}
