/* テスト用のタグとエントリー（test オブジェクトはページごとに作り直されるため、値は定数で持つ） */
var scenarioTags = {
    a: {
        code: 'scenario-tag-a',
        name: 'Scenario Tag A'
    },
    b: {
        code: 'scenario-tag-b',
        name: 'Scenario Tag B'
    }
};
var scenarioEntry = {
    code:  'scenario-tag-entry',
    title: 'シナリオタグの記事',
    text:  '<p>タグを付けた記事です。</p>'
};

/* 一覧から、コードで対象の行を取得する */
var codeRow = function(code) {
    return $('table tbody tr').filter(function() {
        return $(this).find('td code').text().trim() === code;
    });
};

/* 入力画面のタグのチェックボックスを、タグ名で取得する */
var tagCheckbox = function(name) {
    return $('#validate_tag_sets label').filter(function() {
        return $(this).text().trim() === name;
    }).find('input[name="tag_sets[]"]');
};

/* 公開側のタグのバッジを、タグ名で取得する */
var tagBadge = function(name) {
    return $('#entry div.tag a').filter(function() {
        return $(this).text().trim() === name;
    });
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

/* タグを登録するステップ（送信前の入力内容検証を外して、通常の送信にする） */
var registerTagStep = function(code, name) {
    return function() {
        var form = $('form.register');

        test.assert(form.find('input[name="code"]').length === 1, 'タグ登録フォームが表示されていません。');

        form.find('input[name="code"]').val(code);
        form.find('input[name="name"]').val(name);
        form.off('submit');
        test.click('form.register button[type="submit"]');
    };
};

/* 削除するステップ（編集画面を開いた後） */
var deleteStep = function(code) {
    return function() {
        var form = $('form.delete');

        test.assertValue('form.register input[name="code"]', code, '削除対象が ' + code + ' ではありません。');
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
    // ログインできたことを確認し、メニューにタグ管理が無い（初期値は表示しない）ことを確認して、タグ管理ページに移動
    function() {
        test.assertText('body', '管理者さん', 'ログインできていません。');
        test.assertNotExists('a:contains("タグ管理")', 'メニューにタグ管理が表示されています。設定「メニュー設定」の初期値が変わっている可能性があります。');

        test.visit('/admin/tag');
    },
    // 前回のテストデータが残っていないことを確認してタグ登録ページに移動
    function() {
        test.assert(codeRow(scenarioTags.a.code).length === 0, 'タグ ' + scenarioTags.a.code + ' が残っています。前回のテストが中断した可能性があります。');
        test.assert(codeRow(scenarioTags.b.code).length === 0, 'タグ ' + scenarioTags.b.code + ' が残っています。前回のテストが中断した可能性があります。');
        test.click('a:contains("タグ登録")');
    },
    // 1つめのタグを登録
    registerTagStep(scenarioTags.a.code, scenarioTags.a.name),
    // 登録できたことを確認して、タグ登録ページに移動
    function() {
        test.assertText('div.alert-success', 'タグを登録しました。', 'タグを登録できていません。');
        test.assert(codeRow(scenarioTags.a.code).length === 1, '登録したタグ ' + scenarioTags.a.code + ' が一覧にありません。');

        test.click('a:contains("タグ登録")');
    },
    // 大文字・小文字だけが違う名前で登録する（名前の重複になる）
    registerTagStep(scenarioTags.b.code, scenarioTags.a.name.toLowerCase()),
    // 重複のエラーを確認して、正しい名前で登録し直す
    function() {
        test.assertText('div.alert-danger', '入力された名前はすでに使用されています。', '大文字・小文字だけが違う名前で、タグを登録できてしまいます。');

        registerTagStep(scenarioTags.b.code, scenarioTags.b.name)();
    },
    // 登録できたことを確認して、エントリー登録ページに移動
    function() {
        test.assertText('div.alert-success', 'タグを登録しました。', 'タグを登録できていません。');
        test.assert(codeRow(scenarioTags.b.code).length === 1, '登録したタグ ' + scenarioTags.b.code + ' が一覧にありません。');

        test.visit('/admin/entry_form');
    },
    // タグを2つ選んでエントリーを登録
    function() {
        var form = $('form.register');

        test.assert(form.find('input[name="code"]').length === 1, 'エントリー登録フォームが表示されていません。');
        test.assert(tagCheckbox(scenarioTags.a.name).length === 1, '入力画面にタグ ' + scenarioTags.a.name + ' の選択肢がありません。');
        test.assert(tagCheckbox(scenarioTags.b.name).length === 1, '入力画面にタグ ' + scenarioTags.b.name + ' の選択肢がありません。');

        form.find('select[name="public"]').val('all').trigger('change');
        form.find('input[name="code"]').val(scenarioEntry.code);
        form.find('input[name="title"]').val(scenarioEntry.title);
        tagCheckbox(scenarioTags.a.name).prop('checked', true);
        tagCheckbox(scenarioTags.b.name).prop('checked', true);

        fillText(scenarioEntry.text, function() {
            test.click('form.register button[type="submit"]');
        });
    },
    // 登録できて、編集画面でタグが選ばれていることを確認して、公開側の詳細に移動
    function() {
        test.assertText('div.alert-success', 'エントリーを登録しました。', 'エントリーを登録できていません。');
        test.assertValue('form.register input[name="code"]', scenarioEntry.code, '登録したエントリーの編集画面が表示されていません。');
        test.assert(tagCheckbox(scenarioTags.a.name).is(':checked'), '編集画面でタグ ' + scenarioTags.a.name + ' が選ばれていません。');
        test.assert(tagCheckbox(scenarioTags.b.name).is(':checked'), '編集画面でタグ ' + scenarioTags.b.name + ' が選ばれていません。');

        test.visit('/entry/detail/' + scenarioEntry.code);
    },
    // 公開側の詳細にタグが表示されていることを確認して、1つめのタグのリンクを開く
    function() {
        test.assertText('#entry h2', scenarioEntry.title, '公開側の詳細が表示されていません。');
        test.assert(tagBadge(scenarioTags.a.name).length === 1, '公開側の詳細にタグ ' + scenarioTags.a.name + ' が表示されていません。');
        test.assert(tagBadge(scenarioTags.b.name).length === 1, '公開側の詳細にタグ ' + scenarioTags.b.name + ' が表示されていません。');

        test.click(tagBadge(scenarioTags.a.name), 'タグ ' + scenarioTags.a.name + ' のリンクが見つかりません。');
    },
    // タグの一覧（/entry/tag/<コード>/）にエントリーが出ることと、サイドバーのタグを確認して、検索ページに移動
    function() {
        test.assert(location.pathname.indexOf('/entry/tag/' + scenarioTags.a.code + '/') !== -1, 'タグのリンク先が /entry/tag/' + scenarioTags.a.code + '/ になっていません。');
        test.assertText('#entry', scenarioEntry.title, 'タグの一覧に、タグを付けたエントリーがありません。');
        test.assertText('#tag', scenarioTags.a.name, 'サイドバーにタグ ' + scenarioTags.a.name + ' がありません。');
        test.assertText('#tag', scenarioTags.b.name, 'サイドバーにタグ ' + scenarioTags.b.name + ' がありません。');

        test.visit('/search');
    },
    // 2つめのタグだけを選んで検索する
    function() {
        var form = $('#search form');

        test.assert(form.find('input[name="tags[]"][value="' + scenarioTags.b.code + '"]').length === 1, '検索フォームにタグ ' + scenarioTags.b.name + ' の選択肢がありません。');

        form.find('input[name="keyword"]').val('');
        form.find('input[name="tags[]"]').prop('checked', false);
        form.find('input[name="tags[]"][value="' + scenarioTags.b.code + '"]').prop('checked', true);
        test.click('#search form button[type="submit"]', '検索フォームに検索ボタンがありません。');
    },
    // タグで絞り込んだ結果にエントリーが出ることを確認して、エントリー管理ページに移動
    function() {
        test.assertValue('#search input[name="tags[]"]:checked', scenarioTags.b.code, '選んだタグがフォームに残っていません。');
        test.assertText('#search .search-result', scenarioEntry.title, 'タグで検索しても、タグを付けたエントリーが見つかりません。');

        test.visit('/admin/entry');
    },
    // 一覧のタグの列を確認して、編集ページに移動
    function() {
        test.assertText(codeRow(scenarioEntry.code), scenarioTags.a.name, '一覧にタグ ' + scenarioTags.a.name + ' が表示されていません。');
        test.assertText(codeRow(scenarioEntry.code), scenarioTags.b.name, '一覧にタグ ' + scenarioTags.b.name + ' が表示されていません。');

        test.click(codeRow(scenarioEntry.code).find('a:contains("編集")'), '一覧の ' + scenarioEntry.code + ' の編集リンクが見つかりません。');
    },
    // 1つめのタグを外して保存する
    function() {
        test.assertValue('form.register input[name="code"]', scenarioEntry.code, '編集対象が ' + scenarioEntry.code + ' ではありません。');

        tagCheckbox(scenarioTags.a.name).prop('checked', false);

        fillText(scenarioEntry.text, function() {
            test.click('form.register button[type="submit"]');
        });
    },
    // 外したタグだけが外れていることを確認して、外したタグの一覧に移動
    function() {
        test.assertText('div.alert-success', 'エントリーを登録しました。', 'エントリーを編集できていません。');
        test.assert(!tagCheckbox(scenarioTags.a.name).is(':checked'), 'タグ ' + scenarioTags.a.name + ' を外せていません。');
        test.assert(tagCheckbox(scenarioTags.b.name).is(':checked'), 'タグ ' + scenarioTags.b.name + ' まで外れています。');

        test.visit('/entry/tag/' + scenarioTags.a.code + '/');
    },
    // 外したタグの一覧にエントリーが出ないことを確認して、エントリー管理ページに移動
    function() {
        test.assertNoText('#entry', scenarioEntry.title, 'タグを外したのに、タグの一覧にエントリーが残っています。');

        test.visit('/admin/entry');
    },
    // 後始末: エントリーの編集ページに移動
    function() {
        test.click(codeRow(scenarioEntry.code).find('a:contains("編集")'), '一覧の ' + scenarioEntry.code + ' の編集リンクが見つかりません。');
    },
    deleteStep(scenarioEntry.code),
    // 削除できたことを確認して、タグ管理ページに移動
    function() {
        test.assertText('div.alert-success', 'エントリーを削除しました。', 'エントリーを削除できていません。');
        test.assert(codeRow(scenarioEntry.code).length === 0, '削除したエントリーが一覧に残っています。');

        test.visit('/admin/tag');
    },
    // 後始末: 1つめのタグの編集ページに移動
    function() {
        test.click(codeRow(scenarioTags.a.code).find('a:contains("編集")'), '一覧の ' + scenarioTags.a.code + ' の編集リンクが見つかりません。');
    },
    deleteStep(scenarioTags.a.code),
    // 削除できたことを確認して、2つめのタグの編集ページに移動
    function() {
        test.assertText('div.alert-success', 'タグを削除しました。', 'タグを削除できていません。');
        test.assert(codeRow(scenarioTags.a.code).length === 0, '削除したタグ ' + scenarioTags.a.code + ' が一覧に残っています。');

        test.click(codeRow(scenarioTags.b.code).find('a:contains("編集")'), '一覧の ' + scenarioTags.b.code + ' の編集リンクが見つかりません。');
    },
    deleteStep(scenarioTags.b.code),
    // 削除できたことを確認してホームに移動
    function() {
        test.assertText('div.alert-success', 'タグを削除しました。', 'タグを削除できていません。');
        test.assert(codeRow(scenarioTags.b.code).length === 0, '削除したタグ ' + scenarioTags.b.code + ' が一覧に残っています。');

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
