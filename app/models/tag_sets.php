<?php

/**
 * タグ ひも付けの取得
 *
 * associate を付けると、タグのコード・名前も取得する（並び順は、指定が無ければタグの並び順）
 *
 * @param array $queries
 * @param array $options
 *
 * @return array
 */
function select_tag_sets($queries, $options = [])
{
    $queries = db_placeholder($queries);
    $options = [
        'associate' => isset($options['associate']) ? $options['associate'] : false,
    ];

    if ($options['associate'] === true) {
        // 関連するデータを取得
        if (!isset($queries['select'])) {
            $queries['select'] = 'tag_sets.*, '
                               . 'tags.code AS tag_code, '
                               . 'tags.name AS tag_name, '
                               . 'tags.sort AS tag_sort';
        }
        if (!isset($queries['order_by'])) {
            $queries['order_by'] = 'tags.sort, tags.id';
        }

        $queries['from'] = DATABASE_PREFIX . 'tag_sets AS tag_sets '
                         . 'INNER JOIN ' . DATABASE_PREFIX . 'tags AS tags ON tag_sets.tag_id = tags.id';

        // 削除済みデータは取得しない
        if (!isset($queries['where'])) {
            $queries['where'] = 'TRUE';
        }
        $queries['where'] = 'tags.deleted IS NULL AND (' . $queries['where'] . ')';
    } else {
        // タグ ひも付けを取得
        $queries['from'] = DATABASE_PREFIX . 'tag_sets';
    }

    // データを取得
    $results = db_select($queries);

    return $results;
}
