<?php

import('app/services/storage.php');
import('app/services/image.php');

/**
 * メディアの名前が正しいかを確認
 *
 * @param string $name
 * @param bool   $directory
 *
 * @return bool
 */
function service_media_name_valid($name, $directory = false)
{
    if (!is_string($name) || $name === '') {
        return false;
    }

    // 相対指定（.. や . だけの名前）は許可しない
    if (preg_match('/(^|\/)\.{1,2}(\/|$)/', $name)) {
        return false;
    }

    // ディレクトリ（末尾が /）を許可する
    if ($directory === true) {
        return (bool) preg_match('/^[\w\-\.]+\/?$/', $name);
    }

    return (bool) preg_match('/^[\w\-\.]+$/', $name);
}

/**
 * メディアのディレクトリの指定が正しいかを確認
 *
 * 空は、一番上の階層として許可する
 *
 * @param string $directory
 *
 * @return bool
 */
function service_media_directory_valid($directory)
{
    if ($directory === '') {
        return true;
    }
    if (!is_string($directory)) {
        return false;
    }

    foreach (explode('/', $directory) as $name) {
        if (!service_media_name_valid($name)) {
            return false;
        }
    }

    return true;
}

/**
 * メディアがあるかを確認
 *
 * ファイルとディレクトリのどちらでも、同じ名前があれば true を返す
 *
 * @param string $directory
 * @param string $name
 *
 * @return bool
 */
function service_media_exist($directory, $name)
{
    $key = $GLOBALS['config']['file_target']['media'] . ($directory === '' ? '' : $directory . '/');

    if ($GLOBALS['config']['storage_type'] === 'file') {
        return file_exists($key . $name);
    }

    return in_array($name, array_column(service_storage_list($key), 'name'), true);
}

/**
 * ディレクトリの名前を変更
 *
 * 中のファイルとサムネイルも一緒に移動する
 *
 * @param string $directory
 * @param string $name
 * @param string $rename
 *
 * @return bool
 */
function service_media_directory_rename($directory, $name, $rename)
{
    $path   = ($directory === '' ? '' : $directory . '/') . $rename . '/';
    $source = ($directory === '' ? '' : $directory . '/') . $name . '/';

    if (!service_storage_rename($GLOBALS['config']['file_target']['media'] . $path, $GLOBALS['config']['file_target']['media'] . $source)) {
        return false;
    }

    // サムネイルを移動（変更後の名前で残っている古いサムネイルは削除する）
    $thumbnail        = service_media_thumbnail_key($path);
    $thumbnail_source = service_media_thumbnail_key($source);

    service_storage_remove($thumbnail);

    if ($GLOBALS['config']['storage_type'] !== 'file' || is_dir($thumbnail_source)) {
        service_storage_rename($thumbnail, $thumbnail_source);
    }

    return true;
}

/**
 * サムネイルのキーを取得
 *
 * @param string $path
 *
 * @return string
 */
function service_media_thumbnail_key($path)
{
    // メディアと同じ構成で、メディアの領域外に置く（メディアの一覧に表示されないようにするため）
    return $GLOBALS['config']['file_target']['thumbnail'] . 'medias/' . $path;
}

/**
 * サムネイルを作成
 *
 * @param string $path
 *
 * @return bool
 */
function service_media_thumbnail_create($path)
{
    return service_image_thumbnail_storage($GLOBALS['config']['file_target']['media'] . $path, service_media_thumbnail_key($path));
}

/**
 * サムネイルを削除
 *
 * @param string $path
 *
 * @return bool
 */
function service_media_thumbnail_remove($path)
{
    $key = service_media_thumbnail_key($path);

    // サムネイルの無いファイルは何もしない（ディレクトリは中身ごと削除する）
    if (!preg_match('/\/$/', $key) && !service_storage_exist($key)) {
        return true;
    }

    return service_storage_remove($key);
}

/**
 * サムネイルを作成できる環境かを確認
 *
 * どれか1つの形式でも扱えれば true を返す
 *
 * @return bool
 */
function service_media_thumbnail_available()
{
    foreach (['gif', 'jpg', 'png'] as $extension) {
        if (service_image_available($extension)) {
            return true;
        }
    }

    return false;
}

/**
 * 更新が必要なサムネイルを取得
 *
 * FTPなどで直接置いた・変えた・消した画像を、下のディレクトリの中も含めて調べる
 *
 * @param string $directory
 * @param bool   $all 今あるサムネイルも作り直す
 *
 * @return array path（メディアのパス）・exec（create か remove）・stale（サムネイルが元の画像より古いか）の配列
 */
function service_media_thumbnail_check($directory, $all = false)
{
    $prefix     = $directory === '' ? '' : $directory . '/';
    $medias     = service_storage_list_all($GLOBALS['config']['file_target']['media'] . $prefix);
    $thumbnails = service_storage_list_all(service_media_thumbnail_key($prefix));

    $items = [];
    foreach ($medias as $name => $modified) {
        $name = (string)$name;
        if (service_image_extension($name) === null) {
            continue;
        }

        $stale = isset($thumbnails[$name]) && $thumbnails[$name] < $modified;
        if ($all || $stale || !isset($thumbnails[$name])) {
            $items[] = [
                'path'  => $prefix . $name,
                'exec'  => 'create',
                'stale' => $stale,
            ];
        }
    }
    foreach (array_keys(array_diff_key($thumbnails, $medias)) as $name) {
        $items[] = [
            'path'  => $prefix . $name,
            'exec'  => 'remove',
            'stale' => false,
        ];
    }

    return $items;
}

/**
 * サムネイルを更新
 *
 * @param array $item service_media_thumbnail_check() の1件
 *
 * @return bool
 */
function service_media_thumbnail_update($item)
{
    if ($item['exec'] === 'remove') {
        // 調べた後に、同じ名前の画像が登録されていれば残す
        if (service_storage_exist($GLOBALS['config']['file_target']['media'] . $item['path'])) {
            return true;
        }

        return (bool) service_media_thumbnail_remove($item['path']);
    }

    if (service_media_thumbnail_create($item['path'])) {
        return true;
    }

    // 作り直せなければ、前の画像のサムネイルは消す（違う画像が表示され続けないように。無ければ元の画像かアイコンで表示される）
    if ($item['stale']) {
        service_media_thumbnail_remove($item['path']);
    }

    return false;
}

/**
 * サムネイルを一覧
 *
 * @param string $directory
 *
 * @return array
 */
function service_media_thumbnail_list($directory)
{
    $key = service_media_thumbnail_key($directory === '' ? '' : $directory . '/');

    // サムネイルを一度も作成していないディレクトリ
    if ($GLOBALS['config']['storage_type'] === 'file' && !is_dir($key)) {
        return [];
    }

    $names = [];
    foreach (service_storage_list($key) as $thumbnail) {
        if ($thumbnail['type'] === 'file') {
            $names[] = $thumbnail['name'];
        }
    }

    return $names;
}
