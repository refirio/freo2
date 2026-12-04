<!doctype html>
<html>
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title><?php isset($_view['title']) ? h($_view['title'] . ' | ') : '' ?><?php h(preg_match('/^(index|register|password)(_|$)/', $_REQUEST['_work']) ? '' : $GLOBALS['string']['heading_mypage'] . ' | ') ?><?php h($GLOBALS['setting']['title']) ?></title>
        <?php e($_view['widget_sets']['auth_initial']) ?>
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-sRIl4kxILFvY47J16cr9ZwB07vP4J8+LH7qKQnuqkuIAvNWLzeN8tE5YBujZqJLB" crossorigin="anonymous">
        <link href="<?php t($GLOBALS['config']['http_path']) ?><?php t(loader_css('common.css')) ?>" rel="stylesheet">
        <link href="<?php t($GLOBALS['config']['http_path']) ?><?php t(loader_css($_REQUEST['_work'] == 'index' ? 'login.css' : 'auth.css')) ?>" rel="stylesheet">
        <?php isset($_view['link']) ? e($_view['link']) : '' ?>
    </head>
    <body>
