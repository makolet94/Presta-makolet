<?php
/**
 * SORA CAISSE POS
 *
 * @author    Sora Websoft SARL <support@sora-websoft.com>
 * @copyright 2012-2024 Sora Websoft SARL
 * @license   Copyright (c) SARL Sora Websoft
 */

/**
 * Class SoraposCoreCache
 */
class SoraposCoreCache
{

    private static $aAuthorizedClearDirectory = [_PS_MODULE_DIR_ . 'soracaissepos/secure/cache/'];
    private static $sCacheDir                 = _PS_MODULE_DIR_ . 'soracaissepos/secure/cache/';

    public static function save($fileURI, $data)
    {
        $filePath = self::$sCacheDir . $fileURI . '.json';
        if (!file_exists(dirname($filePath))) {
            mkdir(dirname($filePath), 0755, true);
        }
        file_put_contents($filePath, json_encode($data));
    }

    public static function isValid($fileURI, $cacheTimeInMinutes)
    {
        $filePath = self::$sCacheDir . $fileURI;

        if (file_exists($filePath)) {
            $fileCreationTime        = filemtime($filePath);
            $currentTime             = time();
            $timeDifferenceInMinutes = ($currentTime - $fileCreationTime) / 60;
            return $timeDifferenceInMinutes < (int) $cacheTimeInMinutes;
        }
        return false;
    }

    public static function get($fileURI, $bArray = true)
    {
        $filePath = self::$sCacheDir . $fileURI . '.json';
        if (file_exists($filePath)) {
            return json_decode(file_get_contents($filePath), $bArray);
        }
        return false;
    }

    public static function clear($fileURI)
    {
        $filePath = self::$sCacheDir . $fileURI . '.json';
        if (file_exists($filePath)) {
            unlink($filePath);
        }
    }

    public static function clearDirectory($directory = '', $baseURI = null)
    {
        if (empty($baseURI)) {
            $baseURI = self::$sCacheDir;
        }

        // On empèche de clear n'importe quel dossier
        if (!in_array($baseURI, self::$aAuthorizedClearDirectory) && !empty($directory)) {
            return false;
        }

        if (!is_dir($baseURI . $directory)) {
            return false;
        }

        $files = array_diff(scandir($baseURI . $directory), array('.', '..'));

        if (!empty($directory)) {
            if (substr($directory, -1) != '/') {
                $directory .= '/';
            }
        }

        foreach ($files as $file) {
            $path = $baseURI . $directory . $file;
            if (is_dir($path)) {
                self::clearDirectory($directory . $file, $baseURI);
            } else {
                unlink($path);
            }
        }

        return true;
    }
}
