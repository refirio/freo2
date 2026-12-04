<?php import('app/views/header.php') ?>

    <div id="search">
        <h2 class="h3 mt-4 mb-3"><?php h($GLOBALS['string']['heading_search']) ?></h2>

        <form action="<?php t(MAIN_FILE) ?>/search" method="get" class="mb-4">
            <div class="form-group mb-2">
                <label for="search_keyword">キーワード</label>
                <input type="search" name="keyword" value="<?php t($_GET['keyword']) ?>" class="form-control" id="search_keyword">
                <small class="form-text text-secondary">空白で区切ると、すべての語を含むものを探します。</small>
            </div>
            <?php if (count($_view['search_types']) > 1) : ?>
            <div class="form-group mb-2">
                <label>対象</label>
                <div>
                    <?php foreach ($_view['search_types'] as $type_code => $search_type) : ?>
                    <label class="me-3"><input type="checkbox" name="types[]" value="<?php t($type_code) ?>" class="form-check-input"<?php in_array($type_code, $_GET['types'], true) ? e(' checked="checked"') : '' ?>> <?php h($search_type['name']) ?></label>
                    <?php endforeach ?>
                </div>
                <small class="form-text text-secondary">選択すると、その対象で絞り込んで検索します。</small>
            </div>
            <?php endif ?>
            <?php if (!empty($_view['categories'])) : ?>
            <div class="form-group mb-2">
                <label>カテゴリー</label>
                <div class="overflow-y-auto border rounded px-2 py-1" style="max-height: 10rem;">
                    <?php foreach ($_view['search_types'] as $type_code => $search_type) : ?>
                    <?php if (!empty($_view['categories'][$type_code])) : ?>
                    <?php if (count($_view['categories']) > 1) : ?>
                    <div class="small text-secondary"><?php h($search_type['name']) ?></div>
                    <?php endif ?>
                    <div>
                        <?php foreach ($_view['categories'][$type_code] as $category) : ?>
                        <label class="me-3"><input type="checkbox" name="categories[]" value="<?php t($category['code']) ?>" class="form-check-input"<?php in_array($category['code'], $_GET['categories'], true) ? e(' checked="checked"') : '' ?>> <?php h($category['name']) ?></label>
                        <?php endforeach ?>
                    </div>
                    <?php endif ?>
                    <?php endforeach ?>
                </div>
                <small class="form-text text-secondary">選択すると、そのカテゴリーで絞り込んで検索します。</small>
            </div>
            <?php endif ?>
            <?php if (!empty($_view['tags'])) : ?>
            <div class="form-group mb-2">
                <label>タグ</label>
                <div class="overflow-y-auto border rounded px-2 py-1" style="max-height: 10rem;">
                    <?php foreach ($_view['tags'] as $tag) : ?>
                    <label class="me-3"><input type="checkbox" name="tags[]" value="<?php t($tag['code']) ?>" class="form-check-input"<?php in_array($tag['code'], $_GET['tags'], true) ? e(' checked="checked"') : '' ?>> <?php h($tag['name']) ?></label>
                    <?php endforeach ?>
                </div>
                <small class="form-text text-secondary">選択すると、そのタグで絞り込んで検索します。</small>
            </div>
            <?php endif ?>
            <div class="form-group mb-2">
                <label>日時</label>
                <div class="d-flex align-items-center">
                    <input type="date" name="datetime_begin" value="<?php t($_GET['datetime_begin']) ?>" class="form-control" aria-label="日時（から）">
                    <span class="mx-2">〜</span>
                    <input type="date" name="datetime_end" value="<?php t($_GET['datetime_end']) ?>" class="form-control" aria-label="日時（まで）">
                </div>
            </div>
            <div class="form-group mt-3">
                <button type="submit" class="btn btn-primary px-4"><?php h($GLOBALS['string']['button_search']) ?></button>
            </div>
        </form>

        <?php if ($_view['searched']) : ?>
        <h3 class="h4 mb-3"><?php h($GLOBALS['string']['heading_search_result']) ?></h3>

        <?php if (empty($_view['entries'])) : ?>
        <p>見つかりませんでした。</p>
        <?php else : ?>
        <p><?php h($_view['entry_count']) ?>件</p>

        <?php foreach ($_view['entries'] as $entry) : ?>
        <div class="search-result mb-4">
            <h4 class="h5 mb-1"><a href="<?php t(MAIN_FILE . $entry['url']) ?>"><?php h($entry['title']) ?></a></h4>
            <p class="mb-1 text-secondary small"><?php h($entry['type_name']) ?> <time datetime="<?php h(localdate('Y-m-d', $entry['datetime'])) ?>"><?php h(localdate('Y/m/d', $entry['datetime'])) ?></time></p>
            <?php if (!empty($entry['text'])) : ?>
            <p class="mb-0"><?php e(truncate(strip_tags($entry['text']), 100)) ?></p>
            <?php endif ?>
        </div>
        <?php endforeach ?>

        <?php if ($_view['entry_page'] > 1) : ?>
        <ul class="pagination">
            <li class="page-item"><a href="<?php t(MAIN_FILE . $_view['search_pager'] . 1) ?>" class="page-link">&laquo;</a></li>
            <?php for ($i = max(1, $_GET['page'] - floor($GLOBALS['setting']['number_width_search'] / 2)); $i <= min($_view['entry_page'], $_GET['page'] + floor($GLOBALS['setting']['number_width_search'] / 2)); $i++) : ?>
            <li class="page-item<?php if ($i == $_GET['page']) : ?> active<?php endif ?>"><a href="<?php t(MAIN_FILE . $_view['search_pager'] . $i) ?>" class="page-link"><?php t($i) ?></a></li>
            <?php endfor ?>
            <li class="page-item"><a href="<?php t(MAIN_FILE . $_view['search_pager'] . $_view['entry_page']) ?>" class="page-link">&raquo;</a></li>
        </ul>
        <?php endif ?>
        <?php endif ?>
        <?php endif ?>
    </div>

    <?php e($_view['widget_sets']['public_page']) ?>

<?php import('app/views/footer.php') ?>
