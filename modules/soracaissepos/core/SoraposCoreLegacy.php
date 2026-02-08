<?php

class SoraposCoreLegacy
{
    public static function createLegacyClassFile($aFileName)
    {
        if (empty($aFileName)) {
            return false;
        }

        $sClassURI = _PS_MODULE_DIR_ . 'soracaissepos/classes/';

        foreach ($aFileName as $file) {

            if (!file_exists($sClassURI . $file . '.php')) {
                $sNewFileName = str_replace('Pos', 'Sorapos', $file);
                $sContent     = "<?php\n";
                $sContent .= "require_once(_PS_MODULE_DIR_ . 'soracaissepos/classes/" . $sNewFileName . ".php');";

                file_put_contents($sClassURI . $file . '.php', $sContent);
            }
        }
    }

    public static function upgradeAddonsFiles()
    {
        $aAddonsList = [
            'swcheckoutsummary',
            'swposcustomernewsletter',
            'swproductlocation',
            'swcmapexport',
            'swadvancedgiftcard',
            'swinvoiceexport',
            'swsalesexport',
            'swstockmanager',
            'ceosadvancedstock'
        ];

        $aTermList = [
            'PosConfiguration' => 'SoraposConfiguration',
            'PosApi' => 'SoraposApi',
            'PosMail' => 'SoraposMail',
            'PosLoyalty' => 'SoraposLoyalty',
            'PosTools' => 'SoraposTools',
            'PosProduct' => 'SoraposProduct',
            'PosOrder' => 'SoraposOrder',
        ];

        $aFrom = array_values(array_flip($aTermList));
        $aTo = array_values($aTermList);

        foreach ($aAddonsList as $sAddon) {
            if (!file_exists(_PS_MODULE_DIR_ . $sAddon)) {
                continue;
            }

            $aFiles = self::getPhpFiles(_PS_MODULE_DIR_.$sAddon);

            if (empty($aFiles)) {
                continue;
            }

            foreach ($aFiles as $file) {
                $sContent = file_get_contents($file);
                $sContent = str_replace($aFrom, $aTo, $sContent);
                file_put_contents($file, $sContent);
            }
        }

    }

    private static function getPhpFiles($directory)
    {
        $phpFiles = [];

        $files = self::scanDirectory($directory);

        foreach ($files as $file) {
            if (pathinfo($file, PATHINFO_EXTENSION) === 'php') {
                $phpFiles[] = $file;
            }
        }

        return $phpFiles;
    }

    private static function scanDirectory($directory)
    {
        $result = [];

        $files = scandir($directory);
        foreach ($files as $file) {
            if ($file === '.' || $file === '..') {
                continue;
            }

            $filePath = $directory . DIRECTORY_SEPARATOR . $file;
            if (is_dir($filePath)) {
                $result = array_merge($result, self::scanDirectory($filePath));
            } else {
                $result[] = $filePath;
            }
        }

        return $result;
    }
}
