<?php import('app/views/header.php') ?>

    <div id="entry">
        <h2 class="h3 mt-4 mb-3"><?php h($GLOBALS['string']['heading_entry_list']) ?></h2>
        <?php e($GLOBALS['setting']['text_entry_index']) ?>

        <?php foreach ($_view['entries'] as $entry) : ?>
        <h3 class="h4 mb-3"><?php h($entry['title']) ?> <time datetime="<?php h(localdate('Y-m-d', $entry['datetime'])) ?>" class="d-block mt-1 text-secondary fs-6"><?php h(localdate('Y/m/d', $entry['datetime'])) ?></time></h3>

        <?php if (!empty($entry['category_sets'])) : ?>
        <div class="category mb-3">
            <?php foreach ($entry['category_sets'] as $category_sets) : ?>
            <a href="<?php t(MAIN_FILE . $category_sets['url']) ?>" class="badge text-light bg-secondary text-decoration-none"><?php h($category_sets['category_name']) ?></a>
            <?php endforeach ?>
        </div>
        <?php endif ?>

        <?php if (!empty($entry['tag_sets'])) : ?>
        <div class="tag mb-3">
            <?php foreach ($entry['tag_sets'] as $tag_sets) : ?>
            <a href="<?php t(MAIN_FILE . $tag_sets['url']) ?>" class="badge rounded-pill text-dark bg-light border text-decoration-none"><?php h($tag_sets['tag_name']) ?></a>
            <?php endforeach ?>
        </div>
        <?php endif ?>

        <div class="text mb-4">
            <?php if (!empty($entry['thumbnail'])) : ?>
            <p class="mt-1"><img src="<?php t(app_file_url('entry', $entry['id'], $entry['thumbnail'])) ?>" alt="" class="img-fluid rounded"></p>
            <?php endif ?>

            <?php if (!empty($entry['text'])) : ?>
            <p class="mb-1"><?php e(truncate(strip_tags($entry['text'] ?? ''), 100)) ?></p>
            <?php endif ?>
            <p class="mt-1"><a href="<?php t(MAIN_FILE) ?>/entry/detail/<?php h($entry['code']) ?>"><?php h($GLOBALS['string']['text_entry_continue']) ?></a></p>
        </div>
        <?php endforeach ?>

        <?php if ($_view['entry_page'] > 1) : ?>
        <h3 class="h4 mb-3"><?php h($GLOBALS['string']['heading_entry_page']) ?></h3>
        <ul>
            <?php foreach ($_view['entry_pages'] as $i => $entry_page) : ?>
            <li><a href="<?php t(MAIN_FILE . $entry_page) ?>" class="<?php if ($i == $_GET['page']) : ?>selected<?php endif ?>"><?php t($i) ?></a></li>
            <?php endforeach ?>
        </ul>
        <?php endif ?>
    </div>

    <?php if (!empty($_view['categories'])) : ?>
    <div id="category">
        <h3 class="h4 mb-3"><?php h($GLOBALS['string']['heading_category_list']) ?></h3>
        <ul>
            <li><a href="<?php t(MAIN_FILE) ?>/entry/" class="selected"><?php h($GLOBALS['string']['text_category_all']) ?></a></li>
            <?php $depth = 0 ?>
            <?php foreach ($_view['categories'] as $index => $category) : ?>
            <?php if ($index > 0 && $category['depth'] > $depth) : ?>
            <ul>
            <?php elseif ($index > 0) : ?>
            </li>
            <?php for ($i = $depth; $i > $category['depth']; $i--) : ?>
            </ul></li>
            <?php endfor ?>
            <?php endif ?>
            <li><a href="<?php t(MAIN_FILE . $category['url']) ?>"><?php h($category['name']) ?></a>
            <?php $depth = $category['depth'] ?>
            <?php endforeach ?>
            </li>
            <?php for ($i = $depth; $i > 0; $i--) : ?>
            </ul></li>
            <?php endfor ?>
        </ul>
    </div>
    <?php endif ?>

    <?php if (!empty($_view['tags'])) : ?>
    <div id="tag">
        <h3 class="h4 mb-3"><?php h($GLOBALS['string']['heading_tag_list']) ?></h3>
        <ul>
            <?php foreach ($_view['tags'] as $tag) : ?>
            <li><a href="<?php t(MAIN_FILE . $tag['url']) ?>"><?php h($tag['name']) ?></a></li>
            <?php endforeach ?>
        </ul>
    </div>
    <?php endif ?>

    <div id="archive">
        <h3 class="h4 mb-3"><?php h($GLOBALS['string']['heading_archive_list']) ?></h3>
        <ul>
            <?php foreach ($_view['entry_archives'] as $entry_archive) : ?>
            <li><a href="<?php t(MAIN_FILE . $entry_archive['url']) ?>"><?php h(localdate('Y年n月', $entry_archive['month'])) ?>（<?php h($entry_archive['count']) ?>）</a></li>
            <?php endforeach ?>
        </ul>
    </div>

    <?php e($_view['widget_sets']['public_page']) ?>

<?php import('app/views/footer.php') ?>
