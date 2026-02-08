<?php
/**
 * SORA CAISSE POS
 *
 * @author    Sora Websoft SARL <support@sora-websoft.com>
 * @copyright 2012-2024 Sora Websoft SARL
 * @license   Copyright (c) SARL Sora Websoft
 */

/**
 * Class SoraposLog CORE
 */
class SoraposCoreLog
{
    public static function add($mValue, $sLogFile, $sUri = '', $sType = 'log')
    {
        if (!empty($sUri)) {
            $sUri .= '/';
        }
        if ($sType == 'log') {
            ppl($mValue, _PS_MODULE_DIR_ . 'soracaissepos/secure/log/' . $sUri, 'ppp', $sLogFile, true, 1, false);
        } elseif ($sType == 'html') {
            file_put_contents(_PS_MODULE_DIR_ . 'soracaissepos/secure/log/' . $sUri . $sLogFile . '.' . $sType, $mValue);
        }
    }

    public static function rm($sLogFile, $sUri = '', $sExt = 'log')
    {
        if (!empty($sUri)) {
            $sUri .= '/';
        }

        if (file_exists(_PS_MODULE_DIR_ . 'soracaissepos/secure/log/' . $sUri . $sLogFile . '.' . $sExt)) {
            unlink(_PS_MODULE_DIR_ . 'soracaissepos/secure/log/' . $sUri . $sLogFile . '.' . $sExt);
        }
    }

    public static function get($sLogFile, $sUri, $sType = 'log')
    {
        if (!empty($sUri)) {
            $sUri .= '/';
        }

        if (file_exists(_PS_MODULE_DIR_ . 'soracaissepos/secure/log/' . $sUri . $sLogFile . '.' . $sType)) {
            return file_get_contents(_PS_MODULE_DIR_ . 'soracaissepos/secure/log/' . $sUri . $sLogFile . '.' . $sType);
        }

        return 'Log not found';
    }

    public static function exist($sLogFile, $sUri, $sType = 'log')
    {
        if (!empty($sUri)) {
            $sUri .= '/';
        }
        return file_exists(_PS_MODULE_DIR_ . 'soracaissepos/secure/log/' . $sUri . $sLogFile . '.' . $sType);
    }
}
