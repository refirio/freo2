<?php

import('app/services/storage.php');
import('libs/modules/file.php');

/**
 * 画像の拡張子を取得
 *
 * 縮小・サムネイルの作成ができる形式でなければ null を返す
 *
 * @param string $name
 *
 * @return string|null
 */
function service_image_extension($name)
{
    if (!is_string($name) || !preg_match('/\.(gif|jpeg|jpg|jpe|png)$/i', $name, $matches)) {
        return null;
    }

    return strtolower($matches[1]);
}

/**
 * 画像を扱えるかを確認
 *
 * GDが有効でも、形式ごとの関数はビルドによって無いことがあるので、使う関数の有無で確認する
 *
 * @param string $extension
 *
 * @return bool
 */
function service_image_available($extension)
{
    $functions = [
        'gif'  => ['imagecreatefromgif', 'imagegif'],
        'jpeg' => ['imagecreatefromjpeg', 'imagejpeg'],
        'jpg'  => ['imagecreatefromjpeg', 'imagejpeg'],
        'jpe'  => ['imagecreatefromjpeg', 'imagejpeg'],
        'png'  => ['imagecreatefrompng', 'imagepng'],
    ];
    if (!isset($functions[$extension])) {
        return false;
    }

    foreach (array_merge(['imagecreatetruecolor', 'imagecopyresampled'], $functions[$extension]) as $function) {
        if (!function_exists($function)) {
            return false;
        }
    }

    return true;
}

/**
 * アップロードした画像を縮小できる形式かを確認
 *
 * GIFはアニメーションが失われるので縮小しない。JPEGは、向き（Exif）を補正できない環境では縮小しない（保存し直すとExifが消えて、縦の写真が横向きになるため）
 *
 * @param string $extension
 *
 * @return bool
 */
function service_image_shrinkable($extension)
{
    if ($extension === 'gif' || !service_image_available($extension)) {
        return false;
    }

    if ($extension !== 'png') {
        foreach (['exif_read_data', 'imagerotate', 'imageflip'] as $function) {
            if (!function_exists($function)) {
                return false;
            }
        }
    }

    return true;
}

/**
 * 画像の展開に必要なメモリが足りるかを確認
 *
 * GDは画像を展開するので、1ピクセルあたり約4バイト使う。足りないとFatal error になるので、先に確認する
 *
 * @param int $width         元の画像の幅
 * @param int $height        元の画像の高さ
 * @param int $output_width  縮小後の幅の上限
 * @param int $output_height 縮小後の高さの上限
 *
 * @return bool
 */
function service_image_memory($width, $height, $output_width, $output_height)
{
    $limit = ini_get('memory_limit');
    if ($limit === false || $limit === '' || $limit === '-1') {
        return true;
    }

    // 単位（128Mなど）をバイトに換算する（break せずに下の単位まで掛ける）
    $bytes = (int) $limit;
    switch (strtoupper(substr($limit, -1))) {
        case 'G':
            $bytes *= 1024;
        case 'M':
            $bytes *= 1024;
        case 'K':
            $bytes *= 1024;
    }

    // 元の画像と、縮小後の画像（向きを補正するときは、もう1枚）
    $need = $width * $height * 4 + min($width, $output_width) * min($height, $output_height) * 4 * 2;

    return memory_get_usage() + $need + 16 * 1024 * 1024 <= $bytes;
}

/**
 * 画像を指定の範囲に収めて保存
 *
 * 縦横比を保って縮小する（拡大はしない）。JPEGは向き（Exif）を補正する。GDが使えない・画像を開けない・メモリが足りないときは、保存せずに false を返す
 *
 * @param string $source    元の画像（ローカルのファイル。拡張子は無くてもよい）
 * @param string $output    保存先（ローカルのファイル。元の画像と同じでもよい）
 * @param string $extension 画像の拡張子
 * @param int    $width     幅の上限
 * @param int    $height    高さの上限
 * @param int    $quality   JPEGの画質
 * @param bool   $larger    範囲より大きいときだけ保存する
 *
 * @return bool
 */
function service_image_convert($source, $output, $extension, $width, $height, $quality, $larger = false)
{
    if (!service_image_available($extension)) {
        return false;
    }

    $size = @getimagesize($source);
    if ($size === false || $size[0] < 1 || $size[1] < 1) {
        return false;
    }

    // 向きに関係なく範囲に収まっていれば、何もしない
    if ($larger && max($size[0], $size[1]) <= min($width, $height)) {
        return false;
    }

    if (!service_image_memory($size[0], $size[1], max($width, $height), max($width, $height))) {
        return false;
    }

    // 拡張子の付いた一時ファイルに複製する（file_resize() は形式を拡張子で判別するため）
    $temp = tempnam(sys_get_temp_dir(), 'image_');
    if ($temp === false) {
        return false;
    }
    $original = $temp . '_original.' . $extension;
    $resized  = $temp . '_resized.' . $extension;

    $result = copy($source, $original);

    // 向きを補正した後の大きさが範囲に収まっていれば、何もしない
    if ($result && $larger) {
        if (file_orientation($original) >= 5) {
            $size = [$size[1], $size[0]];
        }
        if ($size[0] <= $width && $size[1] <= $height) {
            $result = false;
        }
    }

    if ($result) {
        $result = file_resize($original, $resized, $width, $height, $quality);
    }
    if ($result) {
        $result = copy($resized, $output);
    }

    // 一時ファイルを削除
    foreach ([$temp, $original, $resized] as $file) {
        if (is_file($file)) {
            unlink($file);
        }
    }

    return $result;
}

/**
 * アップロードした画像を、設定の大きさに収まるように縮小
 *
 * 設定（resize_width・resize_height）より大きい画像だけを、その場で書き換える。縮小しなかったときは、ファイルに手を付けずに false を返す
 *
 * @param string $file アップロードされたファイルの場所
 * @param string $name ファイル名（形式の判別に使う）
 *
 * @return bool
 */
function service_image_shrink($file, $name)
{
    $width  = intval($GLOBALS['config']['resize_width']);
    $height = intval($GLOBALS['config']['resize_height']);

    // どちらかが 0 なら縮小しない
    if ($width < 1 || $height < 1) {
        return false;
    }

    $extension = service_image_extension($name);
    if ($extension === null || !service_image_shrinkable($extension)) {
        return false;
    }

    return service_image_convert($file, $file, $extension, $width, $height, $GLOBALS['config']['resize_quality'], true);
}

/**
 * サムネイルを作成
 *
 * @param string $source    元の画像（ローカルのファイル。拡張子は無くてもよい）
 * @param string $output    保存先（ローカルのファイル）
 * @param string $extension 画像の拡張子
 *
 * @return bool
 */
function service_image_thumbnail($source, $output, $extension)
{
    return service_image_convert($source, $output, $extension, $GLOBALS['config']['thumbnail_width'], $GLOBALS['config']['thumbnail_height'], $GLOBALS['config']['thumbnail_quality']);
}

/**
 * ストレージの画像から、サムネイルを作成して保存
 *
 * @param string $key           元の画像のキー
 * @param string $thumbnail_key サムネイルのキー
 *
 * @return bool
 */
function service_image_thumbnail_storage($key, $thumbnail_key)
{
    // 画像を扱えない環境では、ストレージから取得する前にやめる
    $extension = service_image_extension($key);
    if ($extension === null || !service_image_available($extension)) {
        return false;
    }

    if (!service_storage_exist($key)) {
        return false;
    }

    // ローカルの一時ファイルに保存してから作成する（S3でも動くように）
    $temp = tempnam(sys_get_temp_dir(), 'image_');
    if ($temp === false) {
        return false;
    }
    $thumbnail = $temp . '_thumbnail';

    $result = file_put_contents($temp, service_storage_get($key)) !== false;

    if ($result) {
        $result = service_image_thumbnail($temp, $thumbnail, $extension);
    }
    if ($result) {
        service_storage_put(dirname($thumbnail_key) . '/');

        $result = service_storage_put($thumbnail_key, file_get_contents($thumbnail)) !== false;
    }

    // 一時ファイルを削除
    foreach ([$temp, $thumbnail] as $file) {
        if (is_file($file)) {
            unlink($file);
        }
    }

    return $result;
}
