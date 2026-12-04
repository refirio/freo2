<?php

import('app/services/entry.php');
import('app/services/user.php');
import('libs/modules/directory.php');

/**
 * 作業用のディレクトリを取得
 *
 * @param string $token
 *
 * @return string
 */
function service_export_dir($token)
{
    return $GLOBALS['config']['file_target']['temp'] . 'export_' . $token . '/';
}

/**
 * 出力を開始
 *
 * 作業用のディレクトリを作り、出力するURLの一覧を保存する。サーバーに出力するときは、作業用のディレクトリに目印のファイル（directory）を置く
 *
 * @param string $target 出力先（directory: サーバーの export_directory、zip: ZIPファイル）
 *
 * @return array ['token' => トークン, 'urls' => 出力するURLの一覧]
 */
function service_export_start($target = 'directory')
{
    service_export_clean();

    $token = service_user_token();
    $dir   = service_export_dir($token);

    if (!directory_mkdir($dir . 'html/')) {
        error('作業用のディレクトリを作成できません。');
    }
    if ($target === 'directory' && file_put_contents($dir . 'directory', '') === false) {
        error('作業用のディレクトリに書き込めません。');
    }

    $urls = service_export_urls($target);
    if (file_put_contents($dir . 'urls.json', json_encode($urls)) === false) {
        error('出力するURLの一覧を保存できません。');
    }

    return [
        'token' => $token,
        'urls'  => $urls,
    ];
}

/**
 * 出力先を取得
 *
 * @param string $token
 *
 * @return string directory か zip
 */
function service_export_target($token)
{
    return is_file(service_export_dir($token) . 'directory') ? 'directory' : 'zip';
}

/**
 * 出力するURLの一覧を取得
 *
 * @param string $token
 *
 * @return array
 */
function service_export_load($token)
{
    $file = service_export_dir($token) . 'urls.json';
    if (!is_file($file)) {
        return [];
    }

    return json_decode(file_get_contents($file), true);
}

/**
 * 古い作業用のディレクトリを削除
 *
 * 一時ファイルと同じく、temp_retention より古くなったものを削除する
 *
 * @return void
 */
function service_export_clean()
{
    $limit = localdate() - $GLOBALS['config']['temp_retention'];

    foreach (glob($GLOBALS['config']['file_target']['temp'] . 'export_*', GLOB_ONLYDIR) as $dir) {
        if (preg_match('/\/export_[0-9a-f]{32}$/', $dir) && filemtime($dir) < $limit) {
            directory_rmdir($dir . '/');
        }
    }
}

/**
 * 公開エントリーを、未ログインの訪問者と同じ判定で取得
 *
 * 出力の画面は管理者がログインした状態で動くので、権限と属性を外してから取得する。「全体に公開」のものだけを返す
 *
 * @param string $type
 * @param array  $queries
 *
 * @return array
 */
function service_export_select_published($type, $queries)
{
    $authority  = isset($GLOBALS['authority'])  ? $GLOBALS['authority']  : null;
    $attributes = isset($GLOBALS['attributes']) ? $GLOBALS['attributes'] : null;
    unset($GLOBALS['authority'], $GLOBALS['attributes']);

    $where = 'entries.public = ' . db_escape('all');
    if (!empty($queries['where'])) {
        $where .= ' AND (' . $queries['where'] . ')';
    }
    $queries['where'] = $where;

    $entries = service_entry_select_published($type, $queries);

    if ($authority !== null) {
        $GLOBALS['authority'] = $authority;
    }
    if ($attributes !== null) {
        $GLOBALS['attributes'] = $attributes;
    }

    return $entries;
}

/**
 * 出力するURLの一覧を作成
 *
 * @param string $target 出力先（directory か zip）
 *
 * @return array [['url' => URL, 'file' => 出力するファイル], ...]
 */
function service_export_urls($target = 'directory')
{
    $urls = [];

    // トップページ
    $urls[] = '/';

    // エントリーの一覧（1ページも無いときも、一覧からのリンク先なので1ページ目は出力する）
    $limit = max(1, intval($GLOBALS['setting']['number_limit_entry']));

    $counts = service_export_select_published('entry', [
        'select' => 'COUNT(*) AS count',
    ]);
    for ($i = 1; $i <= max(1, ceil($counts[0]['count'] / $limit)); $i++) {
        $urls[] = service_entry_list_url(null, null, $i);
    }

    $categories = model('select_categories', [
        'where'    => 'types.code = ' . db_escape('entry'),
        'order_by' => 'categories.sort, categories.id',
    ], [
        'associate' => true,
    ]);
    foreach ($categories as $category) {
        $counts = service_export_select_published('entry', [
            'select' => 'COUNT(*) AS count',
            'where'  => 'EXISTS(SELECT 1 FROM ' . DATABASE_PREFIX . 'category_sets AS category_sets WHERE category_sets.entry_id = entries.id AND category_sets.category_id IN(' . implode(',', model('descendant_categories', [$category['id']])) . '))',
        ]);
        for ($i = 1; $i <= max(1, ceil($counts[0]['count'] / $limit)); $i++) {
            $urls[] = service_entry_list_url($category['code'], null, $i);
        }
    }

    $tags = model('select_tags', [
        'order_by' => 'tags.sort, tags.id',
    ]);
    foreach ($tags as $tag) {
        $counts = service_export_select_published('entry', [
            'select' => 'COUNT(*) AS count',
            'where'  => 'EXISTS(SELECT 1 FROM ' . DATABASE_PREFIX . 'tag_sets AS tag_sets WHERE tag_sets.entry_id = entries.id AND tag_sets.tag_id = ' . intval($tag['id']) . ')',
        ]);
        for ($i = 1; $i <= max(1, ceil($counts[0]['count'] / $limit)); $i++) {
            $urls[] = service_entry_list_url(null, null, $i, $tag['code']);
        }
    }

    $archives = service_export_select_published('entry', [
        'select'   => 'DATE_FORMAT(entries.datetime, ' . db_escape('%Y-%m') . ') AS month, COUNT(*) AS count',
        'group_by' => 'month',
        'order_by' => 'month DESC',
    ]);
    foreach ($archives as $archive) {
        for ($i = 1; $i <= ceil($archive['count'] / $limit); $i++) {
            $urls[] = service_entry_list_url(null, $archive['month'], $i);
        }
    }

    // エントリーとページの詳細（画像があれば、画像のページも）
    foreach (['entry', 'page'] as $type) {
        $entries = service_export_select_published($type, [
            'order_by' => 'entries.id',
        ]);
        foreach ($entries as $entry) {
            $urls[] = service_entry_url($entry);

            if ($type === 'page' && $GLOBALS['setting']['page_url_omission']) {
                $urls[] = '/' . $entry['code'];
            }
            if (!empty($entry['thumbnail']) || !empty($entry['pictures'])) {
                $urls[] = '/file/' . $type . '/' . $entry['code'];
            }
        }
    }

    // プラグインのページ（config.php の export に、URLの配列か、URLの配列を返す関数の名前を書く）
    foreach (service_export_plugins() as $plugin) {
        if (is_array($plugin['export'])) {
            $urls = array_merge($urls, $plugin['export']);
        } elseif (is_string($plugin['export']) && function_exists($plugin['export'])) {
            $urls = array_merge($urls, call_user_func($plugin['export']));
        }
    }

    $results = [];
    foreach (array_unique($urls) as $url) {
        $results[] = [
            'url'  => $url,
            'file' => service_export_file($url),
        ];
    }

    // RSS（index.html ではHTMLとして配信されるので、拡張子を付ける）
    $results[] = [
        'url'  => '/entry/feed',
        'file' => 'entry/feed.xml',
    ];

    // 存在しないページ（どこにも無いURLを取得して、404のページを出力する。サーバーに出力するときは、出力していないページをPHPが返すので要らない）
    if ($target !== 'directory') {
        $results[] = [
            'url'  => '/export-not-found/',
            'file' => '404.html',
        ];
    }

    return $results;
}

/**
 * 有効なプラグインのうち、静的出力への対応を書いているものを取得
 *
 * @return array [コード => ['name' => 名前, 'export' => config.php の export（書いていなければ null）], ...]
 */
function service_export_plugins()
{
    $results = [];

    if (empty($GLOBALS['plugin'])) {
        return $results;
    }

    foreach ($GLOBALS['plugin'] as $code => $plugin) {
        if (!isset($plugin['setting'])) {
            // 有効なプラグインだけ before.php が setting を入れる
            continue;
        }

        $results[$code] = [
            'name'   => $plugin['name'],
            'export' => array_key_exists('export', $plugin) ? $plugin['export'] : null,
        ];
    }

    return $results;
}

/**
 * URLから出力するファイルを取得
 *
 * /entry/ は entry/index.html、/entry/detail/hello は entry/detail/hello/index.html にする
 *
 * @param string $url
 *
 * @return string
 */
function service_export_file($url)
{
    $path = ltrim((string)parse_url($url, PHP_URL_PATH), '/');

    if ($path !== '' && substr($path, -1) !== '/') {
        $path .= '/';
    }

    return $path . 'index.html';
}

/**
 * ページを取得
 *
 * クッキーを付けずに取得するので、未ログインの訪問者と同じ内容になる
 *
 * @param string $token
 * @param string $url
 *
 * @return array|null ['status' => ステータス, 'body' => 内容]、取得できなければ null
 */
function service_export_fetch($token, $url)
{
    $target = rtrim($GLOBALS['config']['export_fetch_url'], '/') . $url;

    // テスト中は、取得するページもテスト用データベースで描画する
    if (app_test()) {
        $target .= (strpos($target, '?') === false ? '?' : '&') . 'test=export';
    }

    $curl = curl_init($target);
    curl_setopt_array($curl, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT        => 60,
        CURLOPT_HTTPHEADER     => ['X-Freo2-Export: ' . $token],
    ]);
    $body = curl_exec($curl);
    if ($body === false) {
        return null;
    }

    return [
        'status' => curl_getinfo($curl, CURLINFO_RESPONSE_CODE),
        'body'   => $body,
    ];
}

/**
 * ページを描画（コマンドラインから出力するとき）
 *
 * ページごとに別のプロセス（php index.php <URL>）で描画する。トークンは環境変数で渡す（CLIでは環境変数が $_SERVER に入る）
 *
 * @param string $token
 * @param string $url
 *
 * @return string|null 描画したページ、描画できなければ（転送・警告・エラーのとき）null
 */
function service_export_render($token, $url)
{
    // テスト中は、描画するページもテスト用データベースで描画する
    if (app_test()) {
        $url .= (strpos($url, '?') === false ? '?' : '&') . 'test=export';
    }

    // 描画したページは標準出力から受け取る（標準エラー出力は、このコマンドの標準エラー出力にそのまま出す）
    $process = proc_open([PHP_BINARY, 'index.php', $url], [
        1 => ['pipe', 'w'],
        2 => STDERR,
    ], $pipes, null, array_merge(getenv(), [
        'HTTP_X_FREO2_EXPORT' => $token,
    ]));
    if (!is_resource($process)) {
        return null;
    }

    $body = stream_get_contents($pipes[1]);
    fclose($pipes[1]);

    if (proc_close($process) !== 0 || $body === '' || preg_match('/^(WARNING|ERROR): /', $body)) {
        return null;
    }

    return $body;
}

/**
 * HTMLのURLを置き換える内容を取得
 *
 * @return array ['url' => [置き換える前 => 後], 'path' => [置き換える前, ...], 'to' => 置き換えた後のパス]
 */
function service_export_replaces()
{
    $export_url  = rtrim(trim((string)$GLOBALS['setting']['export_url']), '/');
    $export_path = rtrim((string)parse_url($export_url, PHP_URL_PATH), '/') . '/';

    // 絶対URL（管理用のURLと、ファイルの保存先のURL）
    $urls = [
        rtrim($GLOBALS['config']['http_url'], '/') . '/' => $export_url . '/',
    ];
    if ($GLOBALS['config']['storage_type'] === 'file') {
        $urls[rtrim($GLOBALS['config']['storage_url'], '/') . '/'] = $export_url . '/';
    }

    // サイトの中の絶対パス（index.php を含む形を先に）
    $paths = [];
    if (MAIN_FILE !== '') {
        $paths[] = MAIN_FILE . '/';
    }
    $paths[] = $GLOBALS['config']['http_path'];

    return [
        'url'  => $urls,
        'path' => $paths,
        'to'   => $export_path,
    ];
}

/**
 * HTMLのURLを置き換える
 *
 * @param string $html
 * @param array  $replaces service_export_replaces() の戻り値
 *
 * @return string
 */
function service_export_convert($html, $replaces)
{
    // 絶対URL（strtr() は長いものから置き換え、置き換えた結果をもう一度置き換えない）
    $html = strtr($html, $replaces['url']);

    // 属性に書かれたサイトの中の絶対パス（// で始まるURLは除く。1回の置き換えで済ませ、置き換えた結果をもう一度置き換えない）
    $paths = array_map(function ($path) {
        return preg_quote($path, '/');
    }, $replaces['path']);
    $html  = preg_replace('/(\s(?:href|src|action)=["\'])(?:' . implode('|', $paths) . ')(?!\/)/', '${1}' . str_replace(['\\', '$'], ['\\\\', '\\$'], $replaces['to']), $html);

    // RSSは entry/feed.xml に出力する
    $html = preg_replace('/\/entry\/feed(?=["\'<])/', '/entry/feed.xml', $html);

    return $html;
}

/**
 * 取得したページを保存
 *
 * @param string $token
 * @param string $file
 * @param string $content
 *
 * @return bool
 */
function service_export_save($token, $file, $content)
{
    // 作業用のディレクトリの外に書き込まないよう、形を確かめる（service_export_file() が作る形と、RSS・404のページ）
    if (!preg_match('/^([\w\-]+\/)*[\w\-]+\.(html|xml)$/', $file)) {
        return false;
    }

    $path = service_export_dir($token) . 'html/' . $file;

    if (!is_dir(dirname($path)) && !directory_mkdir(dirname($path))) {
        return false;
    }

    return file_put_contents($path, $content) !== false;
}

/**
 * 出力できないページか
 *
 * ワンタイムトークンの入ったフォーム（コメントの投稿など）は、HTMLにするとトークンが古くなって送信できないので、サーバーに出力するときはPHPで表示する
 *
 * @param string $html
 *
 * @return bool
 */
function service_export_dynamic($html)
{
    return (bool)preg_match('/<input\s[^>]*name=["\']_token["\']/i', $html);
}

/**
 * 静的なファイルを複製
 *
 * CSS・JavaScript・画像と、ストレージがファイルのときはアップロードしたファイルを複製する
 *
 * @param string $token
 *
 * @return bool
 */
function service_export_static($token)
{
    $dir = service_export_dir($token) . 'html/';

    $targets = $GLOBALS['config']['export_static'];
    if ($GLOBALS['config']['storage_type'] === 'file') {
        foreach (['entry', 'field', 'media', 'thumbnail'] as $key) {
            $targets[] = $GLOBALS['config']['file_target'][$key];
        }
    }

    foreach ($targets as $target) {
        if (!is_dir($target)) {
            continue;
        }
        if (!service_export_copy($target, $dir . $target)) {
            return false;
        }
    }

    return true;
}

/**
 * ディレクトリを複製
 *
 * 公開しないファイル（.htaccess などの . で始まるファイルと、PHPのファイル）は複製しない
 *
 * @param string $from
 * @param string $to
 *
 * @return bool
 */
function service_export_copy($from, $to)
{
    $from = rtrim($from, '/') . '/';
    $to   = rtrim($to, '/') . '/';

    $items = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($from, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::SELF_FIRST);
    foreach ($items as $item) {
        $name = substr(str_replace('\\', '/', $item->getPathname()), strlen($from));

        if (preg_match('/(^|\/)\./', $name) || preg_match('/\.php$/i', $name)) {
            continue;
        }

        if ($item->isDir()) {
            if (!is_dir($to . $name) && !directory_mkdir($to . $name)) {
                return false;
            }
        } else {
            if (!is_dir(dirname($to . $name)) && !directory_mkdir(dirname($to . $name))) {
                return false;
            }
            if (!copy($item->getPathname(), $to . $name)) {
                return false;
            }
        }
    }

    return true;
}

/**
 * 出力したファイルをZIPにまとめる
 *
 * @param string      $token
 * @param string|null $path  ZIPファイルの保存先（指定しなければ作業用のディレクトリ）
 *
 * @return bool
 */
function service_export_zip($token, $path = null)
{
    $dir = service_export_dir($token);

    if ($path === null) {
        $path = $dir . 'export.zip';
    }

    $zip = new ZipArchive();
    if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
        return false;
    }

    $items = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir . 'html/', FilesystemIterator::SKIP_DOTS));
    foreach ($items as $item) {
        $name = substr(str_replace('\\', '/', $item->getPathname()), strlen($dir . 'html/'));

        if (!$zip->addFile($item->getPathname(), $name)) {
            $zip->close();

            return false;
        }
    }

    return $zip->close();
}

/**
 * 作業用のディレクトリに出力したページを、サーバーの出力先に移す
 *
 * 作業用のディレクトリのページを1つずつ export_directory に移し（移す前のページは、移した時点で入れ替わる）、今回出力しなかったページを削除する。
 * 出力の途中に開かれても、そのページは前のHTMLか新しいHTMLのどちらかで返り、無ければPHPが返す
 *
 * @param string $token
 *
 * @return bool
 */
function service_export_publish($token)
{
    $from = service_export_dir($token) . 'html/';
    $to   = $GLOBALS['config']['export_directory'];

    if (!is_dir($to) && !directory_mkdir($to)) {
        return false;
    }

    $names = [];
    foreach (service_export_files($from) as $name) {
        if (!is_dir(dirname($to . $name)) && !directory_mkdir(dirname($to . $name))) {
            return false;
        }
        if (!rename($from . $name, $to . $name)) {
            return false;
        }

        $names[] = $name;
    }

    return service_export_prune($names);
}

/**
 * サーバーに出力したページを削除
 *
 * @return bool
 */
function service_export_clear()
{
    return service_export_prune([]);
}

/**
 * サーバーに出力したページのうち、残すもの以外を削除
 *
 * . で始まるファイル（.gitkeep など）は削除しない。空になったディレクトリも削除する
 *
 * @param array $keeps 残すページ（export_directory からの相対パス）
 *
 * @return bool
 */
function service_export_prune($keeps)
{
    $dir = $GLOBALS['config']['export_directory'];
    if (!is_dir($dir)) {
        return true;
    }

    $keeps  = array_flip($keeps);
    $result = true;
    foreach (service_export_files($dir) as $name) {
        if (!isset($keeps[$name]) && !unlink($dir . $name)) {
            $result = false;
        }
    }

    // 空になったディレクトリ（深いものから）
    $items = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
    $dirs  = [];
    foreach ($items as $item) {
        if ($item->isDir()) {
            $dirs[] = $item->getPathname();
        }
    }
    foreach ($dirs as $path) {
        if (count(scandir($path)) === 2) {
            rmdir($path);
        }
    }

    return $result;
}

/**
 * サーバーに出力したページの数を取得
 *
 * @return int
 */
function service_export_published()
{
    $dir = $GLOBALS['config']['export_directory'];
    if (!is_dir($dir)) {
        return 0;
    }

    return count(service_export_files($dir));
}

/**
 * ディレクトリの中のファイルを取得
 *
 * . で始まるファイル・ディレクトリは除く
 *
 * @param string $dir
 *
 * @return array ディレクトリからの相対パス
 */
function service_export_files($dir)
{
    $dir     = rtrim($dir, '/') . '/';
    $results = [];

    $items = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS));
    foreach ($items as $item) {
        $name = substr(str_replace('\\', '/', $item->getPathname()), strlen($dir));

        if (!preg_match('/(^|\/)\./', $name)) {
            $results[] = $name;
        }
    }
    sort($results);

    return $results;
}

/**
 * 出力する前の確認
 *
 * @param string $target 出力先（directory か zip）
 *
 * @return array ['errors' => 出力できない理由, 'notices' => 出力しても使えない機能]
 */
function service_export_check($target = 'directory')
{
    $errors  = [];
    $notices = [];

    // 出力できない理由
    if ($target === 'directory') {
        // 出力先（無ければ作るので、その親に書き込めるか）
        $dir = $GLOBALS['config']['export_directory'];
        if (is_dir($dir) ? !is_writable($dir) : !is_writable(dirname($dir))) {
            $errors[] = '出力先（' . $dir . '）に書き込めません。';
        }
    } else {
        // 公開用URL（前後の空白は取り除いて使う）
        $export_url = trim((string)$GLOBALS['setting']['export_url']);
        if ($export_url === '' || !preg_match('/^https?:\/\/[^\/\s]+(\/\S*)?$/', $export_url)) {
            $errors[] = '設定「HTML出力設定」の公開用URLを、http:// か https:// で始まる形で入力してください。';
        }
    }
    if (!function_exists('curl_init')) {
        $errors[] = 'PHP の curl が有効ではありません。';
    }
    if ($target !== 'directory' && !class_exists('ZipArchive')) {
        $errors[] = 'PHP の zip が有効ではありません。';
    }

    // 出力しても使えない機能
    $now = localdate('Y-m-d H:i:s');

    $entries = model('select_entries', [
        'select' => 'COUNT(*) AS count',
        'where'  => 'entries.public != ' . db_escape('all'),
    ], [
        'associate' => true,
    ]);
    if ($target === 'directory') {
        $notices[] = '出力したページは、ログインしている人にも未ログインのときの表示で返します。';

        if ($entries[0]['count'] > 0) {
            $notices[] = '公開範囲が「全体に公開」以外のエントリー・ページ（' . $entries[0]['count'] . '件）は出力せず、PHPで表示します。出力した一覧には表示されません。';
        }
    } elseif ($entries[0]['count'] > 0) {
        $notices[] = '公開範囲が「全体に公開」以外のエントリー・ページ（' . $entries[0]['count'] . '件）は出力しません。会員向けの公開やパスワード認証は使えません。';
    }

    if ($target === 'directory') {
        $notices[] = 'フォームのあるページ（コメントを受け付けているエントリー・ページなど）は出力せず、PHPで表示します。';
    } else {
        $entries = service_export_select_published('entry', [
            'select' => 'COUNT(*) AS count',
            'where'  => 'entries.comment != ' . db_escape('closed'),
        ]);
        $pages = service_export_select_published('page', [
            'select' => 'COUNT(*) AS count',
            'where'  => 'entries.comment != ' . db_escape('closed'),
        ]);
        if ($entries[0]['count'] + $pages[0]['count'] > 0) {
            $notices[] = 'コメントを受け付けているエントリー・ページ（' . ($entries[0]['count'] + $pages[0]['count']) . '件）は、コメントのフォームを出力しません。承認済みのコメントは表示します。';
        }
    }

    $entries = model('select_entries', [
        'select' => 'COUNT(*) AS count',
        'where'  => [
            'entries.public = :public AND (entries.public_begin > :now OR entries.public_end > :now)',
            [
                'public' => 'all',
                'now'    => $now,
            ],
        ],
    ], [
        'associate' => true,
    ]);
    if ($entries[0]['count'] > 0) {
        $notices[] = '公開期間を指定したエントリー・ページ（' . $entries[0]['count'] . '件）があります。公開の開始・終了の日時になっても、出力し直すまで反映されません。';
    }

    // サーバーに出力するときは、出力しないページ（お問い合わせ・ログイン・プラグインのページなど）をPHPが返すので、ZIPファイルのときの注意は要らない
    if ($target === 'directory') {
        $notices[] = 'エントリーなどを編集しても、出力し直すまでは前のページが表示されます。';
        $notices[] = '出力したページを返すには、Webサーバーの設定（同梱の .htaccess と mod_rewrite）が必要です。';

        foreach (service_export_plugins() as $plugin) {
            if ($plugin['export'] === false) {
                $notices[] = 'プラグイン「' . $plugin['name'] . '」は、HTML出力に対応していません。プラグインのページは出力せず、PHPで表示します。';
            } elseif ($plugin['export'] === null) {
                $notices[] = 'プラグイン「' . $plugin['name'] . '」は、HTML出力に対応しているか分かりません。プラグインのページは出力せず、PHPで表示します。';
            }
        }

        return [
            'errors'  => $errors,
            'notices' => $notices,
        ];
    }

    $notices[] = 'お問い合わせ・ログインなどの画面は出力しません。メニューからも外します。（ウィジェットや本文に書いたリンクは外れません。）';

    if ($GLOBALS['config']['storage_protect']) {
        $notices[] = 'APP_STORAGE_PROTECT が有効なので、エントリーの画像・フィールドのファイルを表示できません。';
    }

    // 古い形のURL（パスで表せる形に直す）
    $menus = model('select_menus', [
        'select' => 'COUNT(*) AS count',
        'where'  => 'url LIKE ' . db_escape('%/entry/?%'),
    ]);
    $widgets = model('select_widgets', [
        'select' => 'COUNT(*) AS count',
        'where'  => 'text LIKE ' . db_escape('%/entry/?%'),
    ]);
    if ($menus[0]['count'] + $widgets[0]['count'] > 0) {
        $notices[] = 'メニュー・ウィジェットに、エントリー一覧の古い形のURL（/entry/?…）があります。出力したHTMLでは絞り込みが効かないので、/entry/category/<コード>/ などの形に直してください。';
    }

    // メニューのリンク先のうち、出力しないサイトの中のページ（末尾の / とクエリ文字列は除いて比べる。お問い合わせ・ログイン・検索はメニューから外すので除く）
    $normalize = function ($url) {
        $path = rtrim((string)parse_url($url, PHP_URL_PATH), '/');

        return $path === '' ? '/' : $path;
    };
    $export_paths = array_map($normalize, array_column(service_export_urls('zip'), 'url'));

    $menus = model('select_menus', [
        'where'    => 'enabled = 1',
        'order_by' => 'sort, id',
    ]);
    foreach ($menus as $menu) {
        if (!preg_match('/^\/(?!\/)/', $menu['url']) || preg_match('/^\/(auth|contact|search)(\/|\?|$)/', $menu['url'])) {
            continue;
        }
        if (!in_array($normalize($menu['url']), $export_paths, true)) {
            $notices[] = 'メニュー「' . $menu['title'] . '」（' . $menu['url'] . '）のリンク先は出力しません。HTMLではリンクが切れるので、メニューを無効にするか、リンク先を直してください。';
        }
    }

    // プラグイン
    foreach (service_export_plugins() as $plugin) {
        if ($plugin['export'] === false) {
            $notices[] = 'プラグイン「' . $plugin['name'] . '」は、HTML出力に対応していません。プラグインのページは出力しません。';
        } elseif ($plugin['export'] === null) {
            $notices[] = 'プラグイン「' . $plugin['name'] . '」は、HTML出力に対応しているか分かりません。プラグインのページは出力しません。';
        }
    }

    return [
        'errors'  => $errors,
        'notices' => $notices,
    ];
}
