                <?php if (isset($_GET['ok']) && $_GET['ok'] === 'draft') : ?>
                <div class="alert alert-success">
                    <svg class="bi flex-shrink-0 me-2" width="24" height="24"><use xlink:href="#symbol-exclamation-triangle-fill"/></svg>
                    下書きを保存しました。公開中の内容は変わっていません。
                </div>
                <?php elseif (isset($_GET['ok']) && $_GET['ok'] === 'draft_delete') : ?>
                <div class="alert alert-success">
                    <svg class="bi flex-shrink-0 me-2" width="24" height="24"><use xlink:href="#symbol-exclamation-triangle-fill"/></svg>
                    下書きを破棄しました。
                </div>
                <?php endif ?>
                <?php if (!empty($_view['draft']['draft'])) : ?>
                <?php $draft = $_view['draft']['draft'] ?>
                <div class="alert alert-info entry-draft">
                    <?php if ($_view['draft']['loaded']) : ?>
                    <p class="mb-2">下書き（<?php t(str_replace('-', '/', substr($draft['modified'], 0, 16))) ?><?php if ($draft['user_name'] !== null) : ?> <?php t($draft['user_name']) ?><?php endif ?>）を読み込んでいます。「登録」すると公開中の内容に反映され、下書きは削除されます。</p>
                    <?php else : ?>
                    <p class="mb-2">下書き（<?php t(str_replace('-', '/', substr($draft['modified'], 0, 16))) ?><?php if ($draft['user_name'] !== null) : ?> <?php t($draft['user_name']) ?><?php endif ?>）があります。下の入力欄は、保存されている内容です。</p>
                    <?php endif ?>
                    <?php if ($draft['changed']) : ?>
                    <p class="mb-2 text-danger">下書きを保存した後に、エントリーが更新されています。下書きを反映すると、その更新は下書きの内容で上書きされます。</p>
                    <?php endif ?>
                    <?php if ($_view['draft']['form'] !== null) : ?>
                    <form action="<?php t(MAIN_FILE . $_view['draft']['form']) ?>?id=<?php t($draft['entry_id']) ?>" method="post" class="delete">
                        <input type="hidden" name="_token" value="<?php t($_view['token']) ?>" class="token">
                        <input type="hidden" name="id" value="<?php t($draft['entry_id']) ?>">
                        <input type="hidden" name="type_id" value="<?php t($_view['type']['id']) ?>">
                        <input type="hidden" name="view" value="draft_delete">
                        <?php if ($_view['draft']['loaded']) : ?>
                        <a href="<?php t(MAIN_FILE . $_view['draft']['form']) ?>?id=<?php t($draft['entry_id']) ?>" class="btn btn-secondary btn-sm px-3">下書きを読み込まずに開く</a>
                        <?php else : ?>
                        <a href="<?php t(MAIN_FILE . $_view['draft']['form']) ?>?id=<?php t($draft['entry_id']) ?>&amp;draft=1" class="btn btn-primary btn-sm px-3 draft-load">下書きを読み込む</a>
                        <?php endif ?>
                        <a href="<?php t(MAIN_FILE) ?>/admin/draft_diff?id=<?php t($draft['entry_id']) ?>" class="btn btn-secondary btn-sm px-3 draft-diff">差分を見る</a>
                        <a href="<?php t(MAIN_FILE . $draft['url']) ?>?draft=1" target="_blank" class="btn btn-secondary btn-sm px-3 draft-preview">下書きをプレビュー</a>
                        <button type="submit" class="btn btn-danger btn-sm px-3">下書きを破棄</button>
                    </form>
                    <?php endif ?>
                </div>
                <?php endif ?>
