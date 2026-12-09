<?php

// 設定ファイルを読み込み
import('app/config.php');

// コードカバレッジの記録を開始
if (!isset($_GET['_test'])) {
    service('coverage.php');
    service_coverage_start();
}

// 実際のストレージ（S3など）に書き込まないよう、テスト中はファイルに固定する
$GLOBALS['config']['storage_type'] = 'file';

// ライブラリを読み込み
service('image.php');
service_storage_init();

// 設定を固定する（最後に元に戻す）
$config_keys = ['resize_width', 'resize_height', 'resize_quality', 'thumbnail_width', 'thumbnail_height', 'thumbnail_quality'];
$config_save = [];
foreach ($config_keys as $config_key) {
    $config_save[$config_key] = $GLOBALS['config'][$config_key];
}

$GLOBALS['config']['resize_width']      = 2000;
$GLOBALS['config']['resize_height']     = 2000;
$GLOBALS['config']['resize_quality']    = 85;
$GLOBALS['config']['thumbnail_width']   = 400;
$GLOBALS['config']['thumbnail_height']  = 400;
$GLOBALS['config']['thumbnail_quality'] = 85;

// テスト用のディレクトリ
$image_directory = $GLOBALS['config']['file_target']['temp'] . 'test_image/';

directory_rmdir($image_directory);
directory_mkdir($image_directory);

// 拡張子の取得テスト
{
    // 結果（縮小・サムネイルの作成ができる形式だけ、小文字で返ること）
    test_equals('image extension jpg', service_image_extension('photo.jpg'), 'jpg');
    test_equals('image extension upper', service_image_extension('PHOTO.JPEG'), 'jpeg');
    test_equals('image extension png', service_image_extension('a.b.png'), 'png');
    test_equals('image extension gif', service_image_extension('a.gif'), 'gif');
    test_equals('image extension pdf', service_image_extension('a.pdf'), null);
    test_equals('image extension none', service_image_extension('jpg'), null);
    test_equals('image extension array', service_image_extension(['a.jpg']), null);
}

// 扱える形式の確認テスト
{
    // 結果（対象外の形式は扱えないこと。GIFは縮小しないこと）
    test_equals('image available webp', service_image_available('webp'), false);
    test_equals('image shrinkable gif', service_image_shrinkable('gif'), false);
    test_equals('image shrinkable webp', service_image_shrinkable('webp'), false);
}

// メモリの確認テスト
{
    // データ（メモリの上限を、現在の使用量 + 64MBにする）
    $memory_limit = ini_get('memory_limit');
    ini_set('memory_limit', (string) (memory_get_usage() + 64 * 1024 * 1024));

    // 確認（1000×1000は約4MB、4000×4000は約64MB）
    $small = service_image_memory(1000, 1000, 400, 400);
    $large = service_image_memory(4000, 4000, 400, 400);

    ini_set('memory_limit', '-1');

    $unlimited = service_image_memory(40000, 40000, 400, 400);

    ini_set('memory_limit', $memory_limit);

    // 結果
    test_equals('image memory small', $small, true);
    test_equals('image memory large', $large, false);
    test_equals('image memory unlimited', $unlimited, true);
}

// GDが使えるかを確認（以降の確認は、テスト用の画像の作成も含めてGDに依存する）
$gd = true;
foreach ([
    'imagecreatetruecolor',
    'imagecopyresampled',
    'imagefilledrectangle',
    'imagecolorallocate',
    'imagecolorat',
    'imagecreatefromgif',
    'imagegif',
    'imagecreatefromjpeg',
    'imagejpeg',
    'imagecreatefrompng',
    'imagepng',
] as $function) {
    if (!function_exists($function)) {
        $gd = false;
        break;
    }
}

if (!$gd) {
    test_skip('image tests', 'GDが有効ではありません。');
} else {
    // 一時ファイルが残らないことを確認するため、テスト開始時の数を控えておく
    $temp_count = count(glob(sys_get_temp_dir() . '/image_*'));

    // 画像を指定の範囲に収めるテスト
    {
        // データ（拡張子の無いファイル。アップロードされたファイルと同じ）
        test_image_create($image_directory . 'upload_png', 'png', 800, 600);

        // 確認
        $result = service_image_convert($image_directory . 'upload_png', $image_directory . 'convert.png', 'png', 400, 400, 85);

        // 結果（縦横比を保って収まり、元のファイルは変わらないこと）
        test_equals('image convert', $result, true);
        test_equals('image convert size', test_image_size($image_directory . 'convert.png'), [400, 300]);
        test_equals('image convert original', test_image_size($image_directory . 'upload_png'), [800, 600]);

        // 確認（範囲より大きいときだけ）
        $result = service_image_convert($image_directory . 'upload_png', $image_directory . 'convert_larger.png', 'png', 800, 600, 85, true);

        // 結果（範囲ちょうどなら保存しないこと）
        test_equals('image convert larger (equal)', $result, false);
        test_equals('image convert larger (equal) file', is_file($image_directory . 'convert_larger.png'), false);

        // 確認（範囲より1ピクセルだけ大きい）
        $result = service_image_convert($image_directory . 'upload_png', $image_directory . 'convert_larger.png', 'png', 799, 600, 85, true);

        // 結果
        test_equals('image convert larger (over)', $result, true);
        test_equals('image convert larger (over) size', test_image_size($image_directory . 'convert_larger.png'), [799, 599]);

        // 確認（画像ではないデータ・存在しないファイル・対象外の形式）
        file_put_contents($image_directory . 'broken', '画像ではないデータ');

        // 結果
        test_equals('image convert broken', service_image_convert($image_directory . 'broken', $image_directory . 'broken.jpg', 'jpg', 400, 400, 85), false);
        test_equals('image convert broken file', is_file($image_directory . 'broken.jpg'), false);
        test_equals('image convert nothing', service_image_convert($image_directory . 'nothing', $image_directory . 'nothing.jpg', 'jpg', 400, 400, 85), false);
        test_equals('image convert webp', service_image_convert($image_directory . 'upload_png', $image_directory . 'convert.webp', 'webp', 400, 400, 85), false);
    }

    // アップロードした画像の縮小（PNG）テスト
    {
        // データ
        test_image_create($image_directory . 'shrink_png', 'png', 3000, 1500);

        // 確認
        $result = service_image_shrink($image_directory . 'shrink_png', 'photo.PNG');

        // 結果（その場で、設定の大きさに収まること）
        test_equals('image shrink png', $result, true);
        test_equals('image shrink png size', test_image_size($image_directory . 'shrink_png'), [2000, 1000]);
    }

    // アップロードした画像の縮小（設定より小さい画像）テスト
    {
        // データ
        test_image_create($image_directory . 'shrink_small', 'png', 2000, 1200);

        $before = md5_file($image_directory . 'shrink_small');

        // 確認
        $result = service_image_shrink($image_directory . 'shrink_small', 'photo.png');

        // 結果（ファイルに手を付けないこと）
        test_equals('image shrink small', $result, false);
        test_equals('image shrink small content', md5_file($image_directory . 'shrink_small'), $before);
    }

    // アップロードした画像の縮小（GIF・画像以外）テスト
    {
        // データ
        test_image_create($image_directory . 'shrink_gif', 'gif', 2400, 1200);
        file_put_contents($image_directory . 'shrink_text', 'テキスト');

        // 確認
        $gif  = service_image_shrink($image_directory . 'shrink_gif', 'animation.gif');
        $text = service_image_shrink($image_directory . 'shrink_text', 'text.txt');

        // 結果（縮小しないこと）
        test_equals('image shrink gif', $gif, false);
        test_equals('image shrink gif size', test_image_size($image_directory . 'shrink_gif'), [2400, 1200]);
        test_equals('image shrink text', $text, false);
        test_equals('image shrink text content', file_get_contents($image_directory . 'shrink_text'), 'テキスト');
    }

    // アップロードした画像の縮小（設定で無効）テスト
    {
        // データ
        test_image_create($image_directory . 'shrink_disabled', 'png', 2400, 1200);

        // 確認（どちらかが 0 なら縮小しない）
        $GLOBALS['config']['resize_width'] = 0;

        $width = service_image_shrink($image_directory . 'shrink_disabled', 'photo.png');

        $GLOBALS['config']['resize_width']  = 2000;
        $GLOBALS['config']['resize_height'] = 0;

        $height = service_image_shrink($image_directory . 'shrink_disabled', 'photo.png');

        $GLOBALS['config']['resize_height'] = 2000;

        // 結果
        test_equals('image shrink disabled (width)', $width, false);
        test_equals('image shrink disabled (height)', $height, false);
        test_equals('image shrink disabled size', test_image_size($image_directory . 'shrink_disabled'), [2400, 1200]);
    }

    // アップロードした画像の縮小（メモリ不足）テスト
    {
        // データ（展開に約36MB必要な画像を作成してから、メモリの上限を現在の使用量 + 32MBに下げる）
        test_image_create($image_directory . 'shrink_memory', 'png', 3000, 3000);

        $memory_limit = ini_get('memory_limit');
        ini_set('memory_limit', (string) (memory_get_usage() + 32 * 1024 * 1024));

        // 確認
        $result = service_image_shrink($image_directory . 'shrink_memory', 'photo.png');

        ini_set('memory_limit', $memory_limit);

        // 結果（Fatal error にならず、そのまま残ること）
        test_equals('image shrink memory', $result, false);
        test_equals('image shrink memory size', test_image_size($image_directory . 'shrink_memory'), [3000, 3000]);
    }

    // JPEGの縮小と向きの補正のテスト
    if (!function_exists('exif_read_data') || !function_exists('imagerotate') || !function_exists('imageflip')) {
        // 向きを補正できない環境では、JPEGを縮小しないこと
        test_image_create($image_directory . 'shrink_jpg', 'jpg', 2400, 1200);

        test_equals('image shrinkable jpg (no exif)', service_image_shrinkable('jpg'), false);
        test_equals('image shrink jpg (no exif)', service_image_shrink($image_directory . 'shrink_jpg', 'photo.jpg'), false);
        test_equals('image shrink jpg (no exif) size', test_image_size($image_directory . 'shrink_jpg'), [2400, 1200]);

        test_skip('image orientation tests', 'Exifが有効ではありません。');
    } else {
        // アップロードした画像の縮小（JPEG）テスト
        {
            // データ
            test_image_create($image_directory . 'shrink_jpg', 'jpg', 2400, 1200);

            // 確認
            $result = service_image_shrink($image_directory . 'shrink_jpg', 'photo.jpg');

            // 結果
            test_equals('image shrinkable jpg', service_image_shrinkable('jpg'), true);
            test_equals('image shrink jpg', $result, true);
            test_equals('image shrink jpg size', test_image_size($image_directory . 'shrink_jpg'), [2000, 1000]);
        }

        // 向きの補正（サムネイル）テスト
        {
            // 目印（右上）が、向きを補正した後に来る位置
            $corners = [
                1 => 'top-right',
                2 => 'top-left',
                3 => 'bottom-left',
                4 => 'bottom-right',
                5 => 'bottom-left',
                6 => 'bottom-right',
                7 => 'top-right',
                8 => 'top-left',
            ];

            foreach ($corners as $orientation => $corner) {
                // データ（800×600の右上に目印を置き、向きを記録する）
                test_image_create($image_directory . 'orientation_' . $orientation, 'jpg', 800, 600, $orientation);

                // 確認
                $result = service_image_thumbnail($image_directory . 'orientation_' . $orientation, $image_directory . 'orientation_' . $orientation . '.jpg', 'jpg');

                // 結果（向きを補正した後の大きさで収まり、目印が正しい位置に来ること。保存し直すので、向きの記録は消えること）
                test_equals('image orientation ' . $orientation, $result, true);
                test_equals('image orientation ' . $orientation . ' size', test_image_size($image_directory . 'orientation_' . $orientation . '.jpg'), $orientation >= 5 ? [300, 400] : [400, 300]);
                test_equals('image orientation ' . $orientation . ' corner', test_image_corner($image_directory . 'orientation_' . $orientation . '.jpg'), $corner);
                test_equals('image orientation ' . $orientation . ' exif', file_orientation($image_directory . 'orientation_' . $orientation . '.jpg'), 1);
            }
        }

        // 向きの補正（縮小）テスト
        {
            // データ（横長で保存されていて、表示は縦長になる画像。表示の大きさは 1500×2400）
            test_image_create($image_directory . 'shrink_orientation', 'jpg', 2400, 1500, 6);

            // 確認
            $result = service_image_shrink($image_directory . 'shrink_orientation', 'photo.jpg');

            // 結果（向きを補正した後の大きさで、設定に収まること）
            test_equals('image shrink orientation', $result, true);
            test_equals('image shrink orientation size', test_image_size($image_directory . 'shrink_orientation'), [1250, 2000]);
            test_equals('image shrink orientation corner', test_image_corner($image_directory . 'shrink_orientation'), 'bottom-right');

            // データ（設定より小さい画像は、向きが記録されていても手を付けない）
            test_image_create($image_directory . 'shrink_orientation_small', 'jpg', 800, 600, 6);

            $before = md5_file($image_directory . 'shrink_orientation_small');

            // 確認
            $result = service_image_shrink($image_directory . 'shrink_orientation_small', 'photo.jpg');

            // 結果
            test_equals('image shrink orientation small', $result, false);
            test_equals('image shrink orientation small content', md5_file($image_directory . 'shrink_orientation_small'), $before);
        }

        // 向きの補正（縦横で上限が違う設定）テスト
        {
            // データ（保存は 1800×1000、表示は 1000×1800）
            test_image_create($image_directory . 'shrink_limit', 'jpg', 1800, 1000, 8);

            $GLOBALS['config']['resize_width']  = 1200;
            $GLOBALS['config']['resize_height'] = 2000;

            // 確認（表示の大きさは設定に収まっている）
            $inside = service_image_shrink($image_directory . 'shrink_limit', 'photo.jpg');

            $GLOBALS['config']['resize_width']  = 2000;
            $GLOBALS['config']['resize_height'] = 1200;

            // 確認（表示の高さが設定を超えている）
            $outside = service_image_shrink($image_directory . 'shrink_limit', 'photo.jpg');

            $GLOBALS['config']['resize_height'] = 2000;

            // 結果
            test_equals('image shrink limit inside', $inside, false);
            test_equals('image shrink limit outside', $outside, true);
            test_equals('image shrink limit size', test_image_size($image_directory . 'shrink_limit'), [667, 1200]);
        }
    }

    // ストレージの画像からのサムネイルの作成テスト
    {
        // データ
        test_image_create($image_directory . 'storage.png', 'png', 300, 900);
        file_put_contents($image_directory . 'storage.txt', 'テキスト');

        // 確認
        $result  = service_image_thumbnail_storage($image_directory . 'storage.png', $image_directory . 'thumbnails/storage.png');
        $text    = service_image_thumbnail_storage($image_directory . 'storage.txt', $image_directory . 'thumbnails/storage.txt');
        $nothing = service_image_thumbnail_storage($image_directory . 'nothing.png', $image_directory . 'thumbnails/nothing.png');

        // 結果（保存先のディレクトリも作られること。幅は300 × 400 / 900 = 133.3 を丸める）
        test_equals('image thumbnail storage', $result, true);
        test_equals('image thumbnail storage size', test_image_size($image_directory . 'thumbnails/storage.png'), [133, 400]);
        test_equals('image thumbnail storage text', $text, false);
        test_equals('image thumbnail storage nothing', $nothing, false);
    }

    // 一時ファイルの削除テスト
    {
        // 結果（成功・失敗のどちらでも一時ファイルが残らないこと）
        test_equals('image temp', count(glob(sys_get_temp_dir() . '/image_*')), $temp_count);
    }
}

// テストで作成したファイルを削除
directory_rmdir($image_directory);

// 設定を元に戻す
foreach ($config_save as $config_key => $config_value) {
    $GLOBALS['config'][$config_key] = $config_value;
}

// コードカバレッジの記録を終了
if (!isset($_GET['_test'])) {
    $coverages = service_coverage_end();

    service_coverage_output($coverages, [
        'app/services/image.php',
    ]);
}

/**
 * テスト用の画像を作成
 *
 * 右上の4分の1に赤い目印を置く。向きを指定すると、JPEGにExifの向きを記録する
 *
 * @param string   $file
 * @param string   $extension
 * @param int      $width
 * @param int      $height
 * @param int|null $orientation
 *
 * @return void
 */
function test_image_create($file, $extension, $width, $height, $orientation = null)
{
    $image = imagecreatetruecolor($width, $height);
    imagefilledrectangle($image, 0, 0, $width - 1, $height - 1, imagecolorallocate($image, 20, 20, 200));
    imagefilledrectangle($image, intdiv($width, 2), 0, $width - 1, intdiv($height, 2) - 1, imagecolorallocate($image, 230, 20, 20));

    ob_start();
    if ($extension === 'gif') {
        imagegif($image);
    } elseif ($extension === 'png') {
        imagepng($image);
    } else {
        imagejpeg($image);
    }
    $data = ob_get_clean();

    // 先頭（SOI）の直後に、向きだけを持つExifを入れる
    if ($orientation !== null) {
        $tiff = "MM\x00\x2A\x00\x00\x00\x08" . "\x00\x01" . "\x01\x12\x00\x03\x00\x00\x00\x01" . pack('n', $orientation) . "\x00\x00" . "\x00\x00\x00\x00";
        $exif = "Exif\x00\x00" . $tiff;
        $data = substr($data, 0, 2) . "\xFF\xE1" . pack('n', strlen($exif) + 2) . $exif . substr($data, 2);
    }

    file_put_contents($file, $data);
}

/**
 * 画像の幅と高さを取得
 *
 * @param string $file
 *
 * @return array|null
 */
function test_image_size($file)
{
    if (!is_file($file)) {
        return null;
    }

    $size = getimagesize($file);

    return [$size[0], $size[1]];
}

/**
 * 赤い目印のある位置を取得
 *
 * @param string $file
 *
 * @return string|null
 */
function test_image_corner($file)
{
    $image  = imagecreatefromjpeg($file);
    $width  = imagesx($image);
    $height = imagesy($image);

    $points = [
        'top-left'     => [intdiv($width, 4), intdiv($height, 4)],
        'top-right'    => [intdiv($width * 3, 4), intdiv($height, 4)],
        'bottom-left'  => [intdiv($width, 4), intdiv($height * 3, 4)],
        'bottom-right' => [intdiv($width * 3, 4), intdiv($height * 3, 4)],
    ];

    $corners = [];
    foreach ($points as $corner => $point) {
        $color = imagecolorat($image, $point[0], $point[1]);

        if ((($color >> 16) & 0xFF) > 150 && ($color & 0xFF) < 100) {
            $corners[] = $corner;
        }
    }

    return count($corners) === 1 ? $corners[0] : null;
}
