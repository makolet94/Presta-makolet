<?php
/**
 * SORA CAISSE POS
 *
 * @author    Sora Websoft SARL <support@sora-websoft.com>
 * @copyright 2012-2024 Sora Websoft SARL
 * @license   Copyright (c) SARL Sora Websoft
 */

/**
 * Class SoraposCorePrerequisites CORE
 */
class SoraposCorePrerequisites
{
    public static function checkPhpConfiguration()
    {
        $phpversion        = phpversion();
        $memoryLimit       = ini_get('memory_limit');
        $maxexectime       = ini_get('max_execution_time');
        $iswritable_secure = SoraposCoreFileManager::checkWriteAccessRecursively(_PS_MODULE_DIR_ . 'soracaissepos/');
        $aOk               = ['1', 'on'];

        $results = [
            'allow_url_fopen'          => in_array(strtolower(ini_get('allow_url_fopen')), $aOk),
            'magic_quotes_gpc'         => in_array(strtolower(ini_get('magic_quotes_gpc')), $aOk),
            'openssl'                  => extension_loaded('openssl'),
            'memory_limit'             => self::checkMemoryLimit($memoryLimit, 512),
            'memory_limit_value'       => $memoryLimit,
            'max_execution_time'       => $maxexectime >= 300,
            'max_execution_time_value' => $maxexectime,
            'zip'                      => extension_loaded('zip'),
            'php_version'              => version_compare($phpversion, '5.6.0', '>=') && version_compare($phpversion, '8.3.3', '<=') ? 'ok' : (version_compare($phpversion, '8.3.3', '>') ? 'nov' : 'nok'),
            'php_version_value'        => $phpversion,
            'curl'                     => extension_loaded('curl'),
            'iswritable_secure'        => $iswritable_secure === true ? true : $iswritable_secure,
            'iswritable_secure_path'  => _PS_MODULE_DIR_ . 'soracaissepos/',
            'prestashop_version_min'       => version_compare(_PS_VERSION_, '1.6.0.0') >= 0 ? 'ok' : 'nok',
            'prestashop_version_max'       => version_compare(_PS_VERSION_, '9') < 0 ? 'ok' : 'nok',
            'connector_patch_version' => SoraposConfiguration::get('PATCH_VERSION', 0, 0)
        ];

        return $results;
    }

    private static function checkMemoryLimit($memoryLimit, $memory_limit_value)
    {
        if ($memoryLimit < 0) {
            return true;
        }

        // Convert memory limit to bytes
        $unit  = strtolower(substr($memoryLimit, -1));
        $value = (int) substr($memoryLimit, 0, -1);

        switch ($unit) {
            case 'g':
                $value *= 1024;
            case 'm':
                $value *= 1024;
            case 'k':
                $value *= 1024;
        }

        // Check if memory limit is more than 512M (in bytes)
        return $value >= (int) $memory_limit_value * 1024 * 1024;
    }
}
