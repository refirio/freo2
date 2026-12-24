<?php

import('app/services/draft.php');

// 対象のエントリーを取得
if (empty($_GET['id']) || !is_string($_GET['id'])) {
    error('不正なアクセスです。');
}
$entries = model('select_entries', [
    'where' => [
        'entries.id = :id',
        [
            'id' => $_GET['id'],
        ],
    ],
], [
    'associate' => true,
]);
if (empty($entries)) {
    warning('編集データが見つかりません。');
}
$_view['entry'] = $entries[0];

// 型の定義（入力画面のあるものだけ。無効にしたプラグインの型は開けない）
$_view['definition'] = app_data_type($_view['entry']['type_code']);
if ($_view['definition'] === null || empty($_view['definition']['form'])) {
    error('不正なアクセスです。');
}

// 下書きを取得
$_view['draft'] = service_draft_select($_view['entry']['id']);
if ($_view['draft'] === null) {
    warning('下書きがありません。');
}

// 差分を作成
$_view['diffs'] = service_draft_diff($_view['entry'], $_view['draft']['data']);

// 変わっていない項目の名前
$_view['unchanged'] = [];
foreach ($_view['diffs'] as $diff) {
    if (!$diff['changed']) {
        $_view['unchanged'][] = $diff['name'];
    }
}

// タイトル
$_view['title'] = '下書きの差分';
