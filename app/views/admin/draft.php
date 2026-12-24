<?php import('app/views/admin/header.php') ?>

    <main class="col-md-9 ms-sm-auto col-lg-10 mb-2 px-md-4">
        <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 mb-2">
            <h2 class="h3">
                <svg class="bi flex-shrink-0 me-1 mb-1" width="24" height="24"><use xlink:href="#symbol-list-ul"/></svg>
                コンテンツ
            </h2>
            <nav>
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="<?php t(MAIN_FILE) ?>/admin/">ホーム</a></li>
                    <li class="breadcrumb-item active"><?php h($_view['title']) ?></li>
                </ol>
            </nav>
        </div>

        <div class="card shadow-sm mb-3">
            <div class="card-header heading"><?php h($_view['title']) ?></div>
            <div class="card-body">
                <p>公開中の内容とは別に保存されている下書きの一覧です。差分を確かめてから、編集画面で下書きを読み込んで登録すると反映されます。</p>
                <?php if (empty($_view['drafts'])) : ?>
                <p class="text-secondary mb-0 draft-empty">下書きはありません。</p>
                <?php else : ?>
                <table class="table table-bordered">
                    <thead>
                        <tr>
                            <th class="text-nowrap d-none d-md-table-cell">種類</th>
                            <th class="text-nowrap">タイトル</th>
                            <th class="text-nowrap d-none d-md-table-cell">公開</th>
                            <th class="text-nowrap d-none d-md-table-cell">保存日時</th>
                            <th class="text-nowrap d-none d-md-table-cell">保存した人</th>
                            <th class="text-nowrap">作業</th>
                        </tr>
                    </thead>
                    <tfoot>
                        <tr>
                            <th class="text-nowrap d-none d-md-table-cell">種類</th>
                            <th class="text-nowrap">タイトル</th>
                            <th class="text-nowrap d-none d-md-table-cell">公開</th>
                            <th class="text-nowrap d-none d-md-table-cell">保存日時</th>
                            <th class="text-nowrap d-none d-md-table-cell">保存した人</th>
                            <th class="text-nowrap">作業</th>
                        </tr>
                    </tfoot>
                    <tbody>
                        <?php foreach ($_view['drafts'] as $draft) : ?>
                        <tr class="draft-row" data-entry-id="<?php t($draft['entry_id']) ?>">
                            <td class="d-none d-md-table-cell"><?php h($draft['type']) ?></td>
                            <td>
                                <?php h(truncate($draft['title'], 50)) ?>
                                <?php if ($draft['changed']) : ?>
                                <span class="badge bg-warning text-dark" title="下書きを保存した後に、エントリーが更新されています。">要確認</span>
                                <?php endif ?>
                                <?php if ($draft['title'] !== $draft['entry_title']) : ?>
                                <br><small class="text-secondary">公開中：<?php h(truncate($draft['entry_title'], 50)) ?></small>
                                <?php endif ?>
                            </td>
                            <td class="d-none d-md-table-cell"><span class="badge <?php t(app_badge('public', $draft['entry_public'])) ?>"><?php h($GLOBALS['config']['option']['entry']['public'][$draft['entry_public']] ?? $draft['entry_public']) ?></span></td>
                            <td class="d-none d-md-table-cell"><?php h(localdate('Ymd', $draft['modified']) == localdate('Ymd') ? localdate('H:i:s', $draft['modified']) : localdate('Y/m/d', $draft['modified'])) ?></td>
                            <td class="d-none d-md-table-cell"><?php h($draft['user_name'] ?? '') ?></td>
                            <td>
                                <?php if ($draft['form'] !== null) : ?>
                                <a href="<?php t(MAIN_FILE) ?>/admin/draft_diff?id=<?php t($draft['entry_id']) ?>" class="btn btn-primary btn-sm text-nowrap">差分</a>
                                <a href="<?php t(MAIN_FILE . $draft['form']) ?>?id=<?php t($draft['entry_id']) ?>&amp;draft=1" class="btn btn-primary btn-sm text-nowrap">編集</a>
                                <a href="<?php t(MAIN_FILE . $draft['url']) ?>?draft=1" target="_blank" class="btn btn-secondary btn-sm text-nowrap d-none d-md-inline-block">プレビュー</a>
                                <?php else : ?>
                                <span class="text-secondary">（プラグインが無効です）</span>
                                <?php endif ?>
                            </td>
                        </tr>
                        <?php endforeach ?>
                    </tbody>
                </table>
                <?php endif ?>
            </div>
        </div>
        <?php e($_view['widget_sets']['admin_page']) ?>
    </main>

<?php import('app/views/admin/footer.php') ?>
