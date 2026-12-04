<?php

import('app/services/log.php');

/**
 * タグの登録
 *
 * @param array $queries
 * @param array $options
 *
 * @return resource
 */
function service_tag_insert($queries, $options = [])
{
    // 操作ログの記録
    service_log_record(null, 'tags', 'insert');

    // タグを登録
    $resource = model('insert_tags', $queries, $options);
    if (!$resource) {
        error('データを登録できません。');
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
function service_tag_update($queries, $options = [])
{
    $options = [
        'id'     => isset($options['id'])     ? $options['id']     : null,
        'update' => isset($options['update']) ? $options['update'] : null,
    ];

    // 最終編集日時を確認
    if (isset($options['id']) && isset($options['update']) && (!isset($queries['set']['modified']) || $queries['set']['modified'] !== false)) {
        $tags = model('select_tags', [
            'where' => [
                'tags.id = :id AND tags.modified > :update',
                [
                    'id'     => $options['id'],
                    'update' => $options['update'],
                ],
            ],
        ]);
        if (!empty($tags)) {
            error('編集開始後にデータが更新されています。');
        }
    }

    // 操作ログの記録
    service_log_record(null, 'tags', 'update');

    // タグを編集
    $resource = model('update_tags', $queries, $options);
    if (!$resource) {
        error('データを編集できません。');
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
function service_tag_delete($queries, $options = [])
{
    // 操作ログの記録
    service_log_record(null, 'tags', 'delete');

    // タグを削除
    $resource = model('delete_tags', $queries, $options);
    if (!$resource) {
        error('データを削除できません。');
    }

    return $resource;
}

/**
 * タグの並び順を一括変更
 *
 * @param array $data
 *
 * @return void
 */
function service_tag_sort($data)
{
    // 並び順を更新
    foreach ($data as $id => $sort) {
        if (!preg_match('/^\d+$/', $id)) {
            continue;
        }
        if (!preg_match('/^\d+$/', $sort)) {
            continue;
        }

        $resource = service_tag_update([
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
