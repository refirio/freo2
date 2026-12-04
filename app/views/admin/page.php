<?php import('app/views/admin/header.php') ?>

    <main class="col-md-9 ms-sm-auto col-lg-10 mb-2 px-md-4">
        <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 mb-2">
            <h2 class="h3">
                <svg class="bi flex-shrink-0 me-1 mb-1" width="24" height="24"><use xlink:href="#symbol-list-ul"/></svg>
                コンテンツ
            </h2>
            <nav style="--bs-breadcrumb-divider: '>';">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="<?php t(MAIN_FILE) ?>/admin/">ホーム</a></li>
                    <?php if ($_view['parent'] === null) : ?>
                    <li class="breadcrumb-item active"><?php h($_view['title']) ?></li>
                    <?php else : ?>
                    <li class="breadcrumb-item"><a href="<?php t(MAIN_FILE) ?>/admin/page"><?php h($_view['title']) ?></a></li>
                    <?php foreach ($_view['parents'] as $parent) : ?>
                    <?php if ($parent['code'] === $_view['parent']) : ?>
                    <li class="breadcrumb-item active"><?php h(truncate($parent['title'], 20)) ?></li>
                    <?php else : ?>
                    <li class="breadcrumb-item"><a href="<?php t(MAIN_FILE) ?>/admin/page?parent=<?php t(rawurlencode($parent['code'])) ?>"><?php h(truncate($parent['title'], 20)) ?></a></li>
                    <?php endif ?>
                    <?php endforeach ?>
                    <?php endif ?>
                </ol>
            </nav>
        </div>

        <div class="card shadow-sm mb-3">
            <div class="card-header heading"><?php h($_view['title']) ?></div>
            <div class="card-body">
                <p>時系列ではない記事を管理します。</p>
                <p><a href="<?php t(MAIN_FILE) ?>/admin/page_form<?php if ($_view['parent'] !== null) : ?>?parent=<?php t(rawurlencode($_view['parent'])) ?><?php endif ?>" class="btn btn-primary">ページ登録</a></p>
                <?php if (isset($_GET['ok'])) : ?>
                <div class="alert alert-success">
                    <svg class="bi flex-shrink-0 me-2" width="24" height="24"><use xlink:href="#symbol-exclamation-triangle-fill"/></svg>
                    <?php if ($_GET['ok'] === 'approve') : ?>
                    ページの承認を変更しました。
                    <?php elseif ($_GET['ok'] === 'delete') : ?>
                    ページを削除しました。
                    <?php endif ?>
                </div>
                <?php elseif (isset($_GET['warning'])) : ?>
                <div class="alert alert-danger">
                    <svg class="bi flex-shrink-0 me-2" width="24" height="24"><use xlink:href="#symbol-exclamation-triangle-fill"/></svg>
                    <?php if ($_GET['warning'] === 'approve') : ?>
                    承認対象が選択されていません。
                    <?php elseif ($_GET['warning'] === 'delete') : ?>
                    削除対象が選択されていません。
                    <?php endif ?>
                </div>
                <?php endif ?>

                <form action="<?php t(MAIN_FILE) ?>/admin/page_bulk<?php if ($_view['parent'] !== null) : ?>?parent=<?php t(rawurlencode($_view['parent'])) ?><?php endif ?>" method="post" class="bulk">
                    <input type="hidden" name="_token" value="<?php t($_view['token']) ?>" class="token">
                    <table class="table table-bordered">
                        <thead>
                            <tr>
                                <th class="text-nowrap"><label><input type="checkbox" name="" value="" class="bulks"></label></th>
                                <th class="text-nowrap d-none d-md-table-cell">コード</th>
                                <th class="text-nowrap">タイトル</th>
                                <th class="text-nowrap d-none d-md-table-cell">日時</th>
                                <?php if ($GLOBALS['setting']['page_use_approve']) : ?>
                                <th class="text-nowrap">承認</th>
                                <?php endif ?>
                                <th class="text-nowrap">公開</th>
                                <?php if (!empty($_view['categories'])) : ?>
                                <th class="text-nowrap d-none d-md-table-cell">カテゴリー</th>
                                <?php endif ?>
                                <?php if (!empty($_view['tags'])) : ?>
                                <th class="text-nowrap d-none d-md-table-cell">タグ</th>
                                <?php endif ?>
                                <th class="text-nowrap">作業</th>
                            </tr>
                        </thead>
                        <tfoot>
                            <tr>
                                <th class="text-nowrap"><label><input type="checkbox" name="" value="" class="bulks"></label></th>
                                <th class="text-nowrap d-none d-md-table-cell">コード</th>
                                <th class="text-nowrap">タイトル</th>
                                <th class="text-nowrap d-none d-md-table-cell">日時</th>
                                <?php if ($GLOBALS['setting']['page_use_approve']) : ?>
                                <th class="text-nowrap">承認</th>
                                <?php endif ?>
                                <th class="text-nowrap">公開</th>
                                <?php if (!empty($_view['categories'])) : ?>
                                <th class="text-nowrap d-none d-md-table-cell">カテゴリー</th>
                                <?php endif ?>
                                <?php if (!empty($_view['tags'])) : ?>
                                <th class="text-nowrap d-none d-md-table-cell">タグ</th>
                                <?php endif ?>
                                <th class="text-nowrap">作業</th>
                            </tr>
                        </tfoot>
                        <tbody>
                            <?php foreach ($_view['entries'] as $entry) : ?>
                            <tr>
                                <td><input type="checkbox" name="bulks[]" value="<?php h($entry['id']) ?>"<?php isset($_SESSION['bulk']['entries']['page'][$entry['id']]) ? e('checked="checked"') : '' ?> class="bulk"></td>
                                <td class="d-none d-md-table-cell"><code class="text-dark"><?php h(truncate($entry['code'], 50)) ?></code></td>
                                <td>
                                    <?php if (isset($_view['children'][$entry['code']])) : ?>
                                    <a href="<?php t(MAIN_FILE) ?>/admin/page?parent=<?php t(rawurlencode($entry['code'])) ?>" class="text-dark"><?php h(truncate($entry['title'], 50)) ?></a>
                                    <?php /* 子ページの数
                                    <span class="badge bg-secondary text-nowrap">子ページ <?php h($_view['children'][$entry['code']]) ?></span>
                                    */ ?>
                                    <?php else : ?>
                                    <?php h(truncate($entry['title'], 50)) ?>
                                    <?php endif ?>
                                </td>
                                <td class="d-none d-md-table-cell"><?php h(localdate('Ymd', $entry['datetime']) == localdate('Ymd') ? localdate('H:i:s', $entry['datetime']) : localdate('Y/m/d', $entry['datetime'])) ?></td>
                                <?php if ($GLOBALS['setting']['page_use_approve']) : ?>
                                <td class="text-nowrap"><span class="badge <?php t(app_badge('approved', $entry['approved'])) ?>"><?php h($GLOBALS['config']['option']['entry']['approved'][$entry['approved']]) ?></span></td>
                                <?php endif ?>
                                <td class="text-nowrap"><span class="badge <?php t(app_badge('public', $entry['public'])) ?>"><?php h($GLOBALS['config']['option']['entry']['public'][$entry['public']]) ?></span></td>
                                <?php if (!empty($_view['categories'])) : ?>
                                <td class="d-none d-md-table-cell">
                                    <?php foreach ($entry['category_sets'] as $category_sets) : ?>
                                    <div class="text-nowrap"><?php h($category_sets['category_name']) ?></div>
                                    <?php endforeach ?>
                                </td>
                                <?php endif ?>
                                <?php if (!empty($_view['tags'])) : ?>
                                <td class="d-none d-md-table-cell">
                                    <?php foreach ($entry['tag_sets'] ?? [] as $tag_sets) : ?>
                                    <div class="text-nowrap"><?php h($tag_sets['tag_name']) ?></div>
                                    <?php endforeach ?>
                                </td>
                                <?php endif ?>
                                <td>
                                    <?php if ($entry['public'] !== 'none') : ?>
                                    <a href="<?php t(MAIN_FILE) ?>/page/<?php t($entry['code']) ?>" target="_blank" class="btn btn-primary btn-sm text-nowrap d-none d-md-inline-block">表示</a>
                                    <?php endif ?>
                                    <a href="<?php t(MAIN_FILE) ?>/admin/page_form?id=<?php t($entry['id']) ?>" class="btn btn-primary btn-sm text-nowrap">編集</a>
                                </td>
                            </tr>
                            <?php endforeach ?>
                        </tbody>
                    </table>
                    <p><input type="submit" value="一括削除" class="btn btn-danger"></p>
                </form>
            </div>
        </div>
        <?php e($_view['widget_sets']['admin_page']) ?>
    </main>

<?php import('app/views/admin/footer.php') ?>
