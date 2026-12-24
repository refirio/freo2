<?php import('app/views/admin/header.php') ?>

    <main class="col-md-9 ms-sm-auto col-lg-10 mb-2 px-md-4">
        <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 mb-2">
            <h2 class="h3">
                <svg class="bi flex-shrink-0 me-1 mb-1" width="24" height="24"><use xlink:href="#symbol-pencil-square"/></svg>
                コンテンツ
            </h2>
            <nav>
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="<?php t(MAIN_FILE) ?>/admin/">ホーム</a></li>
                    <?php if (!empty($_view['definition']['list'])) : ?>
                    <li class="breadcrumb-item"><a href="<?php t(MAIN_FILE . $_view['definition']['list']) ?>"><?php h($_view['definition']['name']) ?>管理</a></li>
                    <?php endif ?>
                    <li class="breadcrumb-item"><a href="<?php t(MAIN_FILE . $_view['definition']['form']) ?>?id=<?php t($_view['entry']['id']) ?>"><?php h($_view['definition']['name']) ?>編集</a></li>
                    <li class="breadcrumb-item active"><?php h($_view['title']) ?></li>
                </ol>
            </nav>
        </div>

        <div class="card shadow-sm mb-3">
            <div class="card-header heading"><?php h($_view['title']) ?></div>
            <div class="card-body">
                <?php $draft = $_view['draft'] ?>
                <p class="mb-2">公開中の内容と、下書き（<?php t(str_replace('-', '/', substr($draft['modified'], 0, 16))) ?><?php if ($draft['user_name'] !== null) : ?> <?php t($draft['user_name']) ?><?php endif ?>）を比べています。公開範囲・公開期間・パスワード・属性・画像・ファイルは、下書きに含まれないので比べていません。</p>
                <?php if ($draft['changed']) : ?>
                <p class="mb-2 text-danger">下書きを保存した後に、エントリーが更新されています。下書きを反映すると、その更新は下書きの内容で上書きされます。</p>
                <?php endif ?>
                <div class="mb-3">
                    <a href="<?php t(MAIN_FILE . $_view['definition']['form']) ?>?id=<?php t($_view['entry']['id']) ?>&amp;draft=1" class="btn btn-primary btn-sm px-3">下書きを読み込む</a>
                    <a href="<?php t(MAIN_FILE . $draft['url']) ?>?draft=1" target="_blank" class="btn btn-secondary btn-sm px-3">下書きをプレビュー</a>
                    <a href="<?php t(MAIN_FILE . $_view['definition']['form']) ?>?id=<?php t($_view['entry']['id']) ?>" class="btn btn-secondary btn-sm px-3">編集画面に戻る</a>
                </div>

                <?php if (count($_view['unchanged']) === count($_view['diffs'])) : ?>
                <div class="alert alert-info draft-diff-same">下書きは、公開中の内容と同じです。</div>
                <?php endif ?>

                <?php foreach ($_view['diffs'] as $diff) : ?>
                <?php if (!$diff['changed']) { continue; } ?>
                <div class="draft-diff-item mb-4">
                    <h3 class="h6 fw-bold"><?php h($diff['name']) ?></h3>
                    <?php if ($diff['lines'] !== null) : ?>
                    <div class="table-responsive">
                        <table class="table table-sm table-bordered draft-diff mb-0">
                            <tbody>
                                <?php foreach ($diff['lines'] as $line) : ?>
                                <?php if ($line['type'] === 'skip') : ?>
                                <tr class="skip">
                                    <td colspan="4" class="text-center text-secondary"><?php t($line['count']) ?>行 変更なし</td>
                                </tr>
                                <?php else : ?>
                                <tr class="<?php t($line['type']) ?><?php if ($line['type'] === 'delete') : ?> table-danger<?php elseif ($line['type'] === 'insert') : ?> table-success<?php endif ?>">
                                    <td class="line"><?php t($line['before'] ?? '') ?></td>
                                    <td class="line"><?php t($line['after'] ?? '') ?></td>
                                    <td class="sign"><?php if ($line['type'] === 'delete') : ?>-<?php elseif ($line['type'] === 'insert') : ?>+<?php endif ?></td>
                                    <td class="text"><?php e($line['html']) ?></td>
                                </tr>
                                <?php endif ?>
                                <?php endforeach ?>
                            </tbody>
                        </table>
                    </div>
                    <?php else : ?>
                    <table class="table table-sm table-bordered draft-diff mb-0">
                        <tbody>
                            <tr class="delete table-danger">
                                <th class="label">公開中</th>
                                <td class="text"><?php if ($diff['before'] === '') : ?><span class="text-secondary">（なし）</span><?php else : ?><?php t($diff['before']) ?><?php endif ?></td>
                            </tr>
                            <tr class="insert table-success">
                                <th class="label">下書き</th>
                                <td class="text"><?php if ($diff['after'] === '') : ?><span class="text-secondary">（なし）</span><?php else : ?><?php t($diff['after']) ?><?php endif ?></td>
                            </tr>
                        </tbody>
                    </table>
                    <?php endif ?>
                </div>
                <?php endforeach ?>

                <?php if (!empty($_view['unchanged']) && count($_view['unchanged']) < count($_view['diffs'])) : ?>
                <p class="text-secondary mb-0 draft-diff-unchanged">変更なし：<?php h(implode('、', $_view['unchanged'])) ?></p>
                <?php endif ?>
            </div>
        </div>
        <?php e($_view['widget_sets']['admin_page']) ?>
    </main>

<?php import('app/views/admin/footer.php') ?>
