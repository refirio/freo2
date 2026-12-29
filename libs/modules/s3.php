<?php

/*******************************************************************************

 Functions for S3

*******************************************************************************/

import('libs/vendor/autoload.php');

use Aws\S3\S3Client;
use Aws\S3\Exception\S3Exception;

/**
 * ストレージに接続
 *
 * @param string|null $config
 *
 * @return array
 */
function s3_init($config = [])
{
    static $client = null;
    static $setting = [];

    if (empty($setting)) {
        $setting = $config;
    }
    if (!is_null($client)) {
        return [$client, $setting];
    }

    try {
        $client = new S3Client([
            'credentials' => [
                'key'    => $setting['credential_key'],
                'secret' => $setting['credential_secret'],
            ],
            'region'      => $setting['region'],
            'version'     => $setting['version'],
        ]);
    } catch (S3Exception $e) {
        error('S3Exception: ' . $e->getMessage());
    } catch (Exception $e) {
        error('Exception: ' . $e->getMessage());
    }

    return [$client, $setting];
}

/**
 * オブジェクトを確認
 *
 * @param string $key
 *
 * @return bool
 */
function s3_exist($key)
{
    list($client, $setting) = s3_init();

    $result = false;
    try {
        $result = $client->doesObjectExist($setting['bucket'], $key);
    } catch (S3Exception $e) {
        error('S3Exception: ' . $e->getMessage());
    } catch (Exception $e) {
        error('Exception: ' . $e->getMessage());
    }

    return $result;
}

/**
 * オブジェクトを取得
 *
 * @param string $key
 *
 * @return bool
 */
function s3_get($key)
{
    list($client, $setting) = s3_init();

    $result = false;
    try {
        $result = $client->getObject([
            'Bucket' => $setting['bucket'],
            'Key'    => $key,
        ]);
        $result = $result['Body'];
    } catch (S3Exception $e) {
        error('S3Exception: ' . $e->getMessage());
    } catch (Exception $e) {
        error('Exception: ' . $e->getMessage());
    }

    return $result;
}

/**
 * 署名付きURLを取得
 *
 * @param string      $key
 * @param int         $expire
 * @param string|null $mime
 *
 * @return string|bool
 */
function s3_url($key, $expire, $mime = null)
{
    list($client, $setting) = s3_init();

    $result = false;
    try {
        $queries = [
            'Bucket' => $setting['bucket'],
            'Key'    => $key,
        ];
        if ($mime !== null) {
            $queries['ResponseContentType'] = $mime;
        }

        $command = $client->getCommand('GetObject', $queries);
        $request = $client->createPresignedRequest($command, '+' . intval($expire) . ' seconds');

        $result = (string)$request->getUri();
    } catch (S3Exception $e) {
        error('S3Exception: ' . $e->getMessage());
    } catch (Exception $e) {
        error('Exception: ' . $e->getMessage());
    }

    return $result;
}

/**
 * オブジェクトを保存
 *
 * @param string $key
 * @param string $body|null
 *
 * @return bool
 */
function s3_put($key, $body = null)
{
    list($client, $setting) = s3_init();

    $result = false;
    if (preg_match('/\/$/', $key)) {
        // do nothing.
    } else {
        try {
            $result = $client->putObject([
                'Bucket' => $setting['bucket'],
                'Key'    => $key,
                'Body'   => $body,
            ]);
        } catch (S3Exception $e) {
            error('S3Exception: ' . $e->getMessage());
        } catch (Exception $e) {
            error('Exception: ' . $e->getMessage());
        }
    }

    return $result;
}

/**
 * オブジェクトを複製
 *
 * @param string $key
 * @param string $source
 *
 * @return bool
 */
function s3_copy($key, $source)
{
    list($client, $setting) = s3_init();

    $result = false;
    if (preg_match('/\/$/', $key)) {
        // do nothing.
    } else {
        try {
            $result = $client->copyObject([
                'Bucket'     => $setting['bucket'],
                'Key'        => $key,
                'CopySource' => $setting['bucket'] . '/' . $source,
            ]);
        } catch (S3Exception $e) {
            error('S3Exception: ' . $e->getMessage());
        } catch (Exception $e) {
            error('Exception: ' . $e->getMessage());
        }
    }

    return $result;
}

/**
 * 下の階層も含めてオブジェクトを一覧
 *
 * s3_list() と違い、1000件を超えても最後まで取得する
 *
 * @param string $key
 *
 * @return array キーと更新日時（タイムスタンプ）の組
 */
function s3_list_all($key)
{
    list($client, $setting) = s3_init();

    $objects = [];
    try {
        foreach ($client->getPaginator('ListObjects', [
            'Bucket' => $setting['bucket'],
            'Prefix' => $key,
        ]) as $result) {
            foreach ($result['Contents'] ?? [] as $content) {
                $objects[$content['Key']] = strtotime((string)$content['LastModified']);
            }
        }
    } catch (S3Exception $e) {
        error('S3Exception: ' . $e->getMessage());
    } catch (Exception $e) {
        error('Exception: ' . $e->getMessage());
    }

    return $objects;
}

/**
 * ディレクトリを移動
 *
 * キーの末尾は / にする。途中で失敗しても元のオブジェクトが残るよう、すべて複製してから元を削除する
 *
 * @param string $key
 * @param string $source
 *
 * @return bool
 */
function s3_move($key, $source)
{
    list($client, $setting) = s3_init();

    try {
        // 下のディレクトリの中も含めて取得（1000件を超えるときは、分けて取得する）
        $names = [];
        foreach ($client->getPaginator('ListObjects', [
            'Bucket' => $setting['bucket'],
            'Prefix' => $source,
        ]) as $result) {
            foreach ($result['Contents'] ?? [] as $content) {
                $names[] = substr($content['Key'], strlen($source));
            }
        }
        if (empty($names)) {
            return false;
        }

        foreach ($names as $name) {
            $client->copyObject([
                'Bucket'     => $setting['bucket'],
                'Key'        => $key . $name,
                'CopySource' => $setting['bucket'] . '/' . implode('/', array_map('rawurlencode', explode('/', $source . $name))),
            ]);
        }
        foreach ($names as $name) {
            $client->deleteObject([
                'Bucket' => $setting['bucket'],
                'Key'    => $source . $name,
            ]);
        }
    } catch (S3Exception $e) {
        error('S3Exception: ' . $e->getMessage());
    } catch (Exception $e) {
        error('Exception: ' . $e->getMessage());
    }

    return true;
}

/**
 * オブジェクトを削除
 *
 * キーの末尾が / なら、その下のオブジェクトを、下のディレクトリの中も含めてすべて削除する
 *
 * @param string $key
 *
 * @return bool
 */
function s3_remove($key)
{
    list($client, $setting) = s3_init();

    $result = false;
    if (preg_match('/\/$/', $key)) {
        try {
            $result = $client->listObjects([
                'Bucket'    => $setting['bucket'],
                'Prefix'    => $key,
                'Delimiter' => '/',
            ]);

            if (!empty($result['Contents'])) {
                foreach ($result['Contents'] as $content) {
                    s3_remove($content['Key']);
                }
            }
            if (!empty($result['CommonPrefixes'])) {
                foreach ($result['CommonPrefixes'] as $prefix) {
                    if ($prefix['Prefix'] !== $key) {
                        s3_remove($prefix['Prefix']);
                    }
                }
            }
        } catch (S3Exception $e) {
            error('S3Exception: ' . $e->getMessage());
        } catch (Exception $e) {
            error('Exception: ' . $e->getMessage());
        }

        $result = true;
    } else {
        try {
            $result = $client->deleteObject([
                'Bucket' => $setting['bucket'],
                'Key'    => $key,
            ]);
        } catch (S3Exception $e) {
            error('S3Exception: ' . $e->getMessage());
        } catch (Exception $e) {
            error('Exception: ' . $e->getMessage());
        }
    }

    return $result;
}

/**
 * オブジェクトを一覧
 *
 * @param string $key
 *
 * @return bool
 */
function s3_list($key)
{
    list($client, $setting) = s3_init();

    $result = false;
    try {
        $result = $client->listObjects([
            'Bucket'    => $setting['bucket'],
            'Prefix'    => $key,
            'Delimiter' => '/',
        ]);
    } catch (S3Exception $e) {
        error('S3Exception: ' . $e->getMessage());
    } catch (Exception $e) {
        error('Exception: ' . $e->getMessage());
    }

    return $result;
}
