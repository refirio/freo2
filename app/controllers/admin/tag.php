<?php

// タグを取得
$_view['tags'] = model('select_tags', [
    'order_by' => 'tags.sort, tags.id',
]);

// タイトル
$_view['title'] = 'タグ管理';
