/* テスト用エントリー（test オブジェクトはページごとに作り直されるため、値は定数で持つ） */
var scenarioEntries = {
    open: {
        code:  'scenario-search-open',
        title: 'シナリオ検索の公開記事',
        text:  '<p>検索用の本文です。しらゆき草が咲いています。</p>'
    },
    password: {
        code:     'scenario-search-password',
        title:    'シナリオ検索の認証記事',
        text:     '<p>検索用の本文です。しらゆき草は認証の後で読めます。</p>',
        password: 'scenario1234'
    }
};

/* 検索の語（2つの記事の本文にだけある語と、片方の記事のタイトルにだけある語） */
var searchWords = 'しらゆき草　検索用';

/* エントリー一覧から、コードで対象の行を取得する */
var codeRow = function(code) {
    return $('table tbody tr').filter(function() {
        return $(this).find('td code').text().trim() === code;
    });
};

/* 検索結果のタイトルを取得する */
var resultTitles = function() {
    return $('#search .search-result h4 a').map(function() {
        return $(this).text().trim();
    }).get();
};

/* 本文を入力してからコールバックを実行する */
var fillText = function(html, callback) {
    var textarea = $('form.register textarea[name="text"]');

    if (textarea.length === 0) {
        return test.abort('本文の入力欄が見つかりません。本文形式が「なし」になっている可能性があります。');
    }
    if (!textarea.hasClass('editor')) {
        textarea.val(html);

        return callback();
    }

    // WYSIWYGエディタは非同期に作られるので、admin.js がインスタンスを保持するまで待つ
    return test.wait(function() {
        return window.text != null && typeof window.text.setData === 'function';
    }, function() {
        window.text.setData(html);

        callback();
    }, 'WYSIWYGエディタ（CKEditor）が初期化されませんでした。CDNから読み込めているか確認してください。');
};

/* 検索フォームに入力して送信する */
var submitSearch = function(keyword, types, begin, end) {
    var form = $('#search form');

    test.assert(form.find('input[name="keyword"]').length === 1, '検索フォームが表示されていません。');

    form.find('input[name="keyword"]').val(keyword);
    form.find('input[name="types[]"]').prop('checked', false);
    types.forEach(function(type) {
        form.find('input[name="types[]"][value="' + type + '"]').prop('checked', true);
    });
    form.find('input[name="datetime_begin"]').val(begin);
    form.find('input[name="datetime_end"]').val(end);

    test.click('#search form button[type="submit"]', '検索フォームに検索ボタンがありません。');
};

/* エントリーを登録するステップ */
var registerStep = function(entry) {
    return function() {
        var form = $('form.register');

        test.assert(form.find('input[name="code"]').length === 1, 'エントリー登録フォームが表示されていません。');

        if (entry.password) {
            form.find('select[name="public"]').val('password').trigger('change');
            form.find('input[name="password"]').val(entry.password);
        } else {
            form.find('select[name="public"]').val('all').trigger('change');
        }
        form.find('input[name="code"]').val(entry.code);
        form.find('input[name="title"]').val(entry.title);

        fillText(entry.text, function() {
            test.click('form.register button[type="submit"]');
        });
    };
};

/* エントリーを削除するステップ（編集画面を開いた後） */
var deleteStep = function(entry) {
    return function() {
        var form = $('form.delete');

        test.assertValue('form.register input[name="code"]', entry.code, '削除対象が ' + entry.code + ' ではありません。');
        test.assert(form.length === 1, '削除フォームが表示されていません。');

        form.off('submit');
        test.click('form.delete button[type="submit"]');
    };
};

test.scenario = [
    // 初期ページからログインページに移動
    function() {
        test.assertExists('a:contains("ログイン")', '初期ページにログインへのリンクがありません。');
        test.click('a:contains("ログイン")');
    },
    // 管理者用ページにログイン
    function() {
        var form = $('form:eq(0)');

        test.assert(form.find('input[name="username"]').length === 1, 'ログインフォームが表示されていません。');

        form.find('input[name="username"]').val('admin');
        form.find('input[name="password"]').val('abcd1234');
        test.click('form:eq(0) button[type="submit"]');
    },
    // ログインできたことを確認してエントリー管理ページに移動
    function() {
        test.assertText('body', '管理者さん', 'ログインできていません。');
        test.click('a:contains("エントリー管理")');
    },
    // 前回のテストデータが残っていないことを確認してエントリー登録ページに移動
    function() {
        test.assert(codeRow(scenarioEntries.open.code).length === 0, 'エントリー ' + scenarioEntries.open.code + ' が残っています。前回のテストが中断した可能性があります。');
        test.assert(codeRow(scenarioEntries.password.code).length === 0, 'エントリー ' + scenarioEntries.password.code + ' が残っています。前回のテストが中断した可能性があります。');
        test.click('a:contains("エントリー登録")');
    },
    // 全体に公開するエントリーを登録
    registerStep(scenarioEntries.open),
    // 登録できたことを確認して、もう1件の登録ページに移動
    function() {
        test.assertText('div.alert-success', 'エントリーを登録しました。', 'エントリーを登録できていません。');
        test.assertValue('form.register input[name="code"]', scenarioEntries.open.code, '登録したエントリーの編集画面が表示されていません。');

        test.visit('/admin/entry_form');
    },
    // パスワード認証で公開するエントリーを登録
    registerStep(scenarioEntries.password),
    // 登録できたことを確認して、検索ページに移動
    function() {
        test.assertText('div.alert-success', 'エントリーを登録しました。', 'エントリーを登録できていません。');
        test.assertValue('form.register select[name="public"]', 'password', '登録したエントリーの公開が「パスワード認証で公開」になっていません。');

        test.visit('/search');
    },
    // 検索ページが表示され、まだ結果が出ていないことを確認して、2つの語で検索する
    function() {
        test.assertText('#search h2', '検索', '検索ページが表示されていません。');
        test.assertNotExists('#search .search-result', '検索する前に結果が表示されています。');
        test.assertExists('#search input[name="types[]"][value="entry"]', '対象に「エントリー」がありません。');
        test.assertExists('#search input[name="types[]"][value="page"]', '対象に「ページ」がありません。');

        submitSearch(searchWords, [], '', '');
    },
    // 公開の記事だけが見つかり、認証していない記事は本文の語では見つからないことを確認して、タイトルの語で検索する
    function() {
        var titles = resultTitles();

        test.assertValue('#search input[name="keyword"]', searchWords, '検索した語がフォームに残っていません。');
        test.assert(titles.indexOf(scenarioEntries.open.title) !== -1, '公開の記事が検索結果にありません。');
        test.assert(titles.join('').indexOf(scenarioEntries.password.title) === -1, '認証していない記事が、伏せている本文の語で見つかりました。');
        test.assertText('#search .search-result', 'エントリー', '検索結果に型の名前が表示されていません。');

        submitSearch('シナリオ検索の認証記事', [], '', '');
    },
    // タイトルでは見つかり、伏せた表示になっていることを確認して、対象をページだけにする
    function() {
        var titles = resultTitles();

        test.assert(titles.indexOf('要認証: ' + scenarioEntries.password.title) !== -1, '認証していない記事が、タイトルで見つからないか、タイトルが伏せた表示になっていません。');
        test.assertNoText('#search', 'しらゆき草', '認証していない記事の本文が、検索結果に表示されています。');

        submitSearch(searchWords, ['page'], '', '');
    },
    // ページだけを対象にすると見つからないことを確認して、日時の範囲を過去にする
    function() {
        test.assertValue('#search input[name="types[]"][value="page"]:checked', 'page', '選んだ対象がフォームに残っていません。');
        test.assertText('#search', '見つかりませんでした。', '対象をページだけにしても、エントリーが見つかりました。');

        submitSearch(searchWords, ['entry'], '2000-01-01', '2000-12-31');
    },
    // 範囲の外なので見つからないことを確認して、今日を含む範囲で検索する
    function() {
        test.assertText('#search', '見つかりませんでした。', '日時の範囲の外なのに、記事が見つかりました。');

        submitSearch(searchWords, ['entry'], '2000-01-01', '');
    },
    // 範囲の中なので見つかることを確認して、認証記事の詳細を開く
    function() {
        test.assert(resultTitles().indexOf(scenarioEntries.open.title) !== -1, '日時の範囲の中なのに、記事が見つかりません。');

        test.visit('/entry/detail/' + scenarioEntries.password.code);
    },
    // パスワードで認証する
    function() {
        var form = $('#entry form');

        test.assert(form.find('input[name="password"]').length === 1, '公開側にパスワードの入力フォームが表示されていません。');

        form.find('input[name="password"]').val(scenarioEntries.password.password);
        test.click('#entry form button[type="submit"]', '公開側のパスワードフォームに認証ボタンがありません。');
    },
    // 認証できたことを確認して、もう一度検索ページに移動
    function() {
        test.assertNoText('#entry h2', '要認証', '認証できていません。');

        test.visit('/search');
    },
    // 認証した後は、本文の語でも見つかることを確認する
    function() {
        submitSearch(searchWords, [], '', '');
    },
    function() {
        var titles = resultTitles();

        test.assert(titles.indexOf(scenarioEntries.open.title) !== -1, '公開の記事が検索結果にありません。');
        test.assert(titles.indexOf(scenarioEntries.password.title) !== -1, '認証した記事が、本文の語で見つかりません。');

        test.visit('/admin/entry');
    },
    // 後始末: 公開の記事を削除
    function() {
        test.click(codeRow(scenarioEntries.open.code).find('a:contains("編集")'), '一覧の ' + scenarioEntries.open.code + ' の編集リンクが見つかりません。');
    },
    deleteStep(scenarioEntries.open),
    // 後始末: 認証記事を削除
    function() {
        test.assertText('div.alert-success', 'エントリーを削除しました。', 'エントリーを削除できていません。');
        test.click(codeRow(scenarioEntries.password.code).find('a:contains("編集")'), '一覧の ' + scenarioEntries.password.code + ' の編集リンクが見つかりません。');
    },
    deleteStep(scenarioEntries.password),
    // 削除できたことを確認してホームに移動
    function() {
        test.assertText('div.alert-success', 'エントリーを削除しました。', 'エントリーを削除できていません。');
        test.assert(codeRow(scenarioEntries.open.code).length === 0, '削除したエントリーが一覧に残っています。');
        test.assert(codeRow(scenarioEntries.password.code).length === 0, '削除したエントリーが一覧に残っています。');

        test.click('a:contains("ホーム")');
    },
    // 管理者用ページからログアウト
    function() {
        test.assertExists('a:contains("管理者さん")', '管理者用ページが表示されていません。');

        test.click('a:contains("管理者さん")');
        setTimeout(function() {
            test.click('a:contains("ログアウト")');
        }, 500);
    },
    // ログアウトできたことを確認して初期ページに戻る
    function() {
        test.assertExists('input[name="username"]', 'ログアウトできていません。');
        test.click('a:contains("ホームページへ戻る")');
    }
];
