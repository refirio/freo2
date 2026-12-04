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
                    <li class="breadcrumb-item"><a href="<?php t(MAIN_FILE) ?>/admin/category"><?php h($_view['title']) ?></a></li>
                    <?php foreach ($_view['parents'] as $parent) : ?>
                    <?php if ($parent['code'] === $_view['parent']) : ?>
                    <li class="breadcrumb-item active"><?php h(truncate($parent['name'], 20)) ?></li>
                    <?php else : ?>
                    <li class="breadcrumb-item"><a href="<?php t(MAIN_FILE) ?>/admin/category?parent=<?php t(rawurlencode($parent['code'])) ?>"><?php h(truncate($parent['name'], 20)) ?></a></li>
                    <?php endif ?>
                    <?php endforeach ?>
                    <?php endif ?>
                </ol>
            </nav>
        </div>

        <div class="card shadow-sm mb-3">
            <div class="card-header heading"><?php h($_view['title']) ?></div>
            <div class="card-body">
                <p>エントリーの分類を管理します。</p>
                <p><a href="<?php t(MAIN_FILE) ?>/admin/category_form<?php if ($_view['parent'] !== null) : ?>?parent=<?php t(rawurlencode($_view['parent'])) ?><?php endif ?>" class="btn btn-primary">カテゴリー登録</a></p>
                <?php if (isset($_GET['ok'])) : ?>
                <div class="alert alert-success">
                    <svg class="bi flex-shrink-0 me-2" width="24" height="24"><use xlink:href="#symbol-exclamation-triangle-fill"/></svg>
                    <?php if ($_GET['ok'] === 'post') : ?>
                    カテゴリーを登録しました。
                    <?php elseif ($_GET['ok'] === 'sort') : ?>
                    カテゴリーを並び替えました。
                    <?php elseif ($_GET['ok'] === 'delete') : ?>
                    カテゴリーを削除しました。
                    <?php endif ?>
                </div>
                <?php elseif (isset($_GET['warning'])) : ?>
                <div class="alert alert-danger">
                    <svg class="bi flex-shrink-0 me-2" width="24" height="24"><use xlink:href="#symbol-exclamation-triangle-fill"/></svg>
                    <?php if ($_GET['warning'] === 'delete') : ?>
                    削除対象が選択されていません。
                    <?php endif ?>
                </div>
                <?php endif ?>

                <form action="<?php t(MAIN_FILE) ?>/admin/category_sort<?php if ($_view['parent'] !== null) : ?>?parent=<?php t(rawurlencode($_view['parent'])) ?><?php endif ?>" method="post" id="sortable">
                    <input type="hidden" name="_token" value="<?php t($_view['token']) ?>" class="token">
                    <table class="table table-bordered">
                        <thead>
                            <tr>
                                <th class="text-nowrap">対象</th>
                                <th class="text-nowrap d-none d-md-table-cell">コード</th>
                                <th class="text-nowrap">名前</th>
                                <th class="text-nowrap">並び順</th>
                                <th class="text-nowrap">作業</th>
                            </tr>
                        </thead>
                        <tfoot>
                            <tr>
                                <th class="text-nowrap">対象</th>
                                <th class="text-nowrap d-none d-md-table-cell">コード</th>
                                <th class="text-nowrap">名前</th>
                                <th class="text-nowrap">並び順</th>
                                <th class="text-nowrap">作業</th>
                            </tr>
                        </tfoot>
                        <tbody>
                            <?php foreach ($_view['categories'] as $category) : ?>
                            <tr id="sort_<?php h($category['id']) ?>">
                                <td><?php h($category['type_name']) ?></td>
                                <td class="d-none d-md-table-cell"><code class="text-dark"><?php h(truncate($category['code'], 50)) ?></code></td>
                                <td>
                                    <?php if (isset($_view['children'][$category['code']])) : ?>
                                    <a href="<?php t(MAIN_FILE) ?>/admin/category?parent=<?php t(rawurlencode($category['code'])) ?>" class="text-dark"><?php h(truncate($category['name'], 50)) ?></a>
                                    <?php else : ?>
                                    <?php h(truncate($category['name'], 50)) ?>
                                    <?php endif ?>
                                </td>
                                <td><span class="handle text-nowrap"><svg class="bi flex-shrink-0 me-1 mb-1" width="16" height="16"><use xlink:href="#symbol-arrow-down-up"/></svg></span></td>
                                <td><a href="<?php t(MAIN_FILE) ?>/admin/category_form?id=<?php t($category['id']) ?>" class="btn btn-primary btn-sm text-nowrap">編集</a></td>
                            </tr>
                            <?php endforeach ?>
                        </tbody>
                    </table>
                </form>
            </div>
        </div>
        <?php e($_view['widget_sets']['admin_page']) ?>
    </main>

<?php import('app/views/admin/footer.php') ?>
