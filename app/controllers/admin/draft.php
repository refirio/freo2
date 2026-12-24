<?php

import('app/services/draft.php');

// 下書きを取得（1つのエントリーに1件までなので、ページ送りはしない）
$_view['drafts'] = service_draft_select_all();

// タイトル
$_view['title'] = '下書き管理';
