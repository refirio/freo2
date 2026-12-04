<?php import('app/views/header.php') ?>

    <div id="page-<?php h($_view['entry']['code']) ?>">
        <h2 class="h3 mt-4 mb-3"><?php h($_view['entry']['title']) ?></h2>
        <?php e($GLOBALS['setting']['text_page_index']) ?>

        <?php if (!empty($_view['entry']['category_sets'])) : ?>
        <div class="category mb-3">
            <?php foreach ($_view['entry']['category_sets'] as $category_sets) : ?>
            <?php if ($category_sets['url'] === null) : ?>
            <span class="badge text-light bg-secondary"><?php h($category_sets['category_name']) ?></span>
            <?php else : ?>
            <a href="<?php t(MAIN_FILE . $category_sets['url']) ?>" class="badge text-light bg-secondary text-decoration-none"><?php h($category_sets['category_name']) ?></a>
            <?php endif ?>
            <?php endforeach ?>
        </div>
        <?php endif ?>

        <?php if (!empty($_view['entry']['tag_sets'])) : ?>
        <div class="tag mb-3">
            <?php foreach ($_view['entry']['tag_sets'] as $tag_sets) : ?>
            <?php if ($tag_sets['url'] === null) : ?>
            <span class="badge rounded-pill text-dark bg-light border"><?php h($tag_sets['tag_name']) ?></span>
            <?php else : ?>
            <a href="<?php t(MAIN_FILE . $tag_sets['url']) ?>" class="badge rounded-pill text-dark bg-light border text-decoration-none"><?php h($tag_sets['tag_name']) ?></a>
            <?php endif ?>
            <?php endforeach ?>
        </div>
        <?php endif ?>

        <?php if (!empty($_view['entry']['pictures']) && !empty($_view['entry']['thumbnail'])) : ?>
        <div class="images">
            <div class="image my-3"><a href="<?php t(MAIN_FILE) ?>/file/page/<?php t($_view['entry']['code']) ?>"><img src="<?php t(app_file_url('entry', $_view['entry']['id'], $_view['entry']['thumbnail'])) ?>" alt="" class="img-fluid rounded"></a></div>
        </div>
        <?php elseif (!empty($_view['entry']['pictures']) || !empty($_view['entry']['thumbnail'])) : ?>
        <div class="images">
            <?php if (!empty($_view['entry']['pictures'])) : ?>
            <div class="image my-3">
                <?php foreach ($_view['entry']['pictures'] as $picture) : ?>
                <img src="<?php t(app_file_url('entry', $_view['entry']['id'], $picture)) ?>" alt="" class="img-fluid rounded">
                <?php endforeach ?>
            </div>
            <?php elseif (!empty($_view['entry']['thumbnail'])) : ?>
            <div class="image my-3">
                <img src="<?php t(app_file_url('entry', $_view['entry']['id'], $_view['entry']['thumbnail'])) ?>" alt="" class="img-fluid rounded">
            </div>
            <?php endif ?>
        </div>
        <?php endif ?>

        <?php if (!empty($_view['entry']['text'])) : ?>
        <div class="text">
            <?php e($_view['entry']['text']) ?>
        </div>
        <?php endif ?>

        <?php import('app/views/field.php') ?>

        <?php import('app/views/password_form.php') ?>
    </div>

    <?php import('app/views/comment.php') ?>

    <?php import('app/views/comment_form.php') ?>

    <?php e($_view['widget_sets']['public_page']) ?>

<?php import('app/views/footer.php') ?>
