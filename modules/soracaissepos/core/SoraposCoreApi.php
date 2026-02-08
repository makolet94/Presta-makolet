<?php
/**
 * SORA CAISSE POS
 *
 * @author    Sora Websoft SARL <support@sora-websoft.com>
 * @copyright 2012-2024 Sora Websoft SARL
 * @license   Copyright (c) SARL Sora Websoft
 */

/**
 * Class SoraposCoreApi
 */
class SoraposCoreApi
{
    private static $instance = null;

    private function __construct()
    {
        // Private constructor to prevent instantiation
    }

    public static function getInstance()
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }

        return self::$instance;
    }

    private function validatePatch($patch_version)
    {
        SoraposConfiguration::update('PATCH_LAST_CHECK', time(), 0, 0);
        SoraposConfiguration::update('PATCH_VERSION', $patch_version, 0, 0);
        return true;
    }

    public function checkPatch($module_version, $bForce = false)
    {
        // on check une fois par 24h
        if ($bForce == true  || SoraposConfiguration::get('PATCH_LAST_CHECK', 0, 0, 0) + 86400 < time()) {

            $patch_version = SoraposConfiguration::get('PATCH_VERSION', 0, 0);

            if (empty($patch_version)) {
                $patch_version = '1.0.0';
            }

            $this->patchConnector($module_version, $patch_version);
        }
    }

    private function patchConnector($module_version, $patch_version)
    {
        // On interroge le serveur pour savoir si un patch est disponible pour notre version du connecteur caisse
        $url = 'https://www.sora-caisse.com/modules/swrepository/autoupdate/';

        $aHttpQuery = http_build_query([
            'key'           => md5('sorapos_core_api'),
            'moduleversion' => $module_version,
            'patchversion'  => $patch_version
        ]);

        $ctx = stream_context_create(
            array(
                'http' => array(
                    'timeout' => 4,
                    'method'  => 'GET'
                ),
                'ssl'  => array('verify_peer' => false, 'verify_peer_name' => false)
            )
        );

        $mReturn = file_get_contents($url . '?' . $aHttpQuery, false, $ctx);

        // Si le serveur des patchs est injoignable
        // on termine le processus et on retentera dans 24h
        if ($mReturn === false) {
            return $this->validatePatch($patch_version);
        }

        if (stripos($mReturn, 'message') !== false) {
            // si on reçoit un message c'est aucun patch n'est disponible
            // donc on a fini le processus
            return $this->validatePatch($patch_version);
        }

        // on récupère les zip contenant tous les patchs de retard
        $sPatchURI = _PS_MODULE_DIR_ . 'soracaissepos/secure/patches/';

        if (!file_exists($sPatchURI)) {
            mkdir($sPatchURI, 0755, true);
        }

        // On décompresse avec ZipArchive ou PclZip
        $tempZipFile = $sPatchURI . 'patches.zip';
        
        file_put_contents($tempZipFile, $mReturn);

        if (!file_exists($tempZipFile) || filesize($tempZipFile) === 0) {
            return $this->validatePatch($patch_version);
        }
        if (class_exists('ZipArchive', false)) {
            $zip = new ZipArchive();
            if ($zip->open($tempZipFile) === true && $zip->extractTo($sPatchURI) && $zip->close()) {
                $bSuccess = true;
            } else {
                $bSuccess = false;
            }

            @unlink($tempZipFile);

        } else {
            $sPclZipUri = $this->loadPclZipLib();
            require_once $sPclZipUri;
            $zip  = new PclZip($sZipFile);
            $list = $zip->extract(PCLZIP_OPT_PATH, $sPatchURI, PCLZIP_OPT_REPLACE_NEWER);

            foreach ($list as $file) {

                if ($file['status'] != 'ok' && $file['status'] != 'already_a_directory') {
                    $bSuccess = false;
                    break;
                }
            }

            $bSuccess = true;
        }

        if ($bSuccess == true) {
            $aPatchURI  = scandir($sPatchURI);
            $aException = ['.', '..', 'patches.zip'];

            foreach ($aPatchURI as $patchuri) {

                if (in_array($patchuri, $aException)) {
                    continue;
                }

                // On mets à jours les fichiers du module soracaissepos
                if (is_dir($sPatchURI . $patchuri)) {
                    $source      = $sPatchURI . $patchuri;
                    $destination = _PS_MODULE_DIR_ . 'soracaissepos';

                    self::recursiveCopy($source, $destination, 'soracaissepos');
                }

                $aSubPatchURI = scandir($sPatchURI . $patchuri);

                // on récupère les fichiers et dossiers commençant par un underscore
                $aUnderscoreFiles = array_filter($aSubPatchURI, function ($file) {
                    return strpos($file, '_') === 0;
                });

                if (!empty($aUnderscoreFiles)) {
                    foreach ($aUnderscoreFiles as $underscoreFile) {

                        if (is_dir($sPatchURI . $patchuri . '/' . $underscoreFile)) {
                            // on traite la mise à jour des modules attachés au connecteur caisse
                            if ($underscoreFile == '_modules') {
                                // on mets à jour les fichiers des modules attachés au connecteur caisse
                                $aModuleList = scandir($sPatchURI . $patchuri . '/' . $underscoreFile);

                                foreach ($aModuleList as $module) {
                                    if (in_array($module, $aException)) {
                                        continue;
                                    }

                                    $source      = $sPatchURI . $patchuri . '/' . $underscoreFile . '/' . $module;
                                    $destination = _PS_MODULE_DIR_ . $module;

                                    // todo in array module autorisé dans secure
                                    if (is_dir($destination) && file_exists($destination)) {
                                        self::recursiveCopy($source, $destination, $module);
                                    }

                                    // on traite les fichiers à supprimer des modules attachés au connecteur caisse
                                    if (file_exists($sPatchURI . $patchuri . '/' . $underscoreFile . '/' . $module . '/_dodel.md')) {
                                        $sDel = file_get_contents($sPatchURI . $patchuri . '/' . $underscoreFile . '/' . $module . '/_dodel.md');
                                        if (!empty($sDel)) {
                                            $aDel = explode("\n", trim($sDel));
                                            foreach ($aDel as $file) {
                                                if (empty($file)) {
                                                    continue;
                                                }

                                                $sURI = _PS_MODULE_DIR_ . $module . $file;

                                                if (file_exists($sURI)) {
                                                    if (is_dir($sURI)) {
                                                        self::deleteFolder($sURI, $module);
                                                    } else {
                                                        @unlink($sURI);
                                                    }
                                                }
                                            }
                                        }
                                    }

                                    $sqlFile = $sPatchURI . $patchuri . '/' . $underscoreFile . '/' . $module . '/_sql.php';
                                    if (file_exists($sqlFile)) {
                                        // Patch SQL modules tiers
                                        require_once $sqlFile;
                                        $function = 'execute_' . $module . '_SQL';
                                        if (function_exists($function)) {
                                            $function();
                                        }

                                        unlink($sqlFile);
                                    }
                                }
                            }

                        } elseif (is_file($sPatchURI . $patchuri . '/' . $underscoreFile)) {

                            // on traite les fichiers à supprimer du module soracaissepos
                            if ($underscoreFile == '_dodel.md') {

                                $sDel = file_get_contents($sPatchURI . $patchuri . '/' . $underscoreFile);
                                if (!empty($sDel)) {
                                    $aDel = explode("\n", trim($sDel));
                                    foreach ($aDel as $file) {
                                        if (empty($file)) {
                                            continue;
                                        }

                                        $sURI = _PS_MODULE_DIR_ . 'soracaissepos' . $file;

                                        if (file_exists($sURI)) {
                                            if (is_dir($sURI)) {
                                                self::deleteFolder($sURI, 'soracaissepos');
                                            } else {
                                                @unlink($sURI);
                                            }
                                        }
                                    }
                                }
                            } elseif ($underscoreFile == '_sql.php') {
                                $sqlFile = $sPatchURI . $patchuri . '/' . $underscoreFile;
                                if (file_exists($sqlFile)) {
                                    // Patch SQL modules tiers
                                    require_once $sqlFile;
                                    $function = 'execute_soracaissepos_SQL';
                                    if (function_exists($function)) {
                                        $function();
                                    }
                                }
                            }
                        }
                    }
                }

                $this->validatePatch($patchuri);
                self::deleteFolder($sPatchURI . $patchuri);
            }

        }

        return false;
    }

    private function loadPclZipLib()
    {
        $sUri = _PS_ROOT_DIR_ . DIRECTORY_SEPARATOR . 'tools' . DIRECTORY_SEPARATOR . 'pclzip' .
            DIRECTORY_SEPARATOR . 'pclzip.lib.php';
        if (file_exists($sUri)) {
            return $sUri;
        } else {
            return _PS_MODULE_DIR_ . 'soracaissepos' . DIRECTORY_SEPARATOR . 'lib' .
                DIRECTORY_SEPARATOR . 'pclzip' . DIRECTORY_SEPARATOR . 'pclzip.lib.php';
        }
    }

    protected static function recursiveCopy($src, $dst, $logname)
    {

        $dir = opendir($src);

        @mkdir($dst);
        while (false !== ($file = readdir($dir))) {
            if (($file != '.') && ($file != '..')) {

                if (strpos($file, '_') === 0) {
                    continue;
                }

                if (is_dir($src . '/' . $file)) {
                    ppl($src . '/' . $file . ' -> ' . $dst . '/' . $file, _PS_MODULE_DIR_ . 'soracaissepos/secure/log/', 'ppp', 'patchlog-' . $logname, true, 4);
                    self::recursiveCopy($src . '/' . $file, $dst . '/' . $file, $logname);
                } else {

                    ppl($src . '/' . $file . ' -> ' . $dst . '/' . $file, _PS_MODULE_DIR_ . 'soracaissepos/secure/log/', 'ppp', 'patchlog-' . $logname, true, 4);
                    copy($src . '/' . $file, $dst . '/' . $file);
                }
            }
        }
        closedir($dir);
    }

    protected function deleteFolder($sFolder, $sStopOnFolder = null)
    {
        if (empty($sFolder)) {
            return false;
        }

        if (substr(strrev($sFolder), 0, 1) == DIRECTORY_SEPARATOR) {
            $sFolder = substr($sFolder, 0, -1);
        }

        if (!empty($sStopOnFolder) && substr($sFolder, -strlen($sStopOnFolder)) === $sStopOnFolder) {
            return false;
        }

        if (is_dir($sFolder)) {

            $files = scandir($sFolder);

            foreach ($files as $file) {
                if ($file != "." && $file != "..") {
                    if (is_dir($sFolder . DIRECTORY_SEPARATOR . $file)) {
                        self::deleteFolder($sFolder . DIRECTORY_SEPARATOR . $file, $sStopOnFolder);
                    } else {
                        @unlink($sFolder . DIRECTORY_SEPARATOR . $file);
                    }
                }
            }

            rmdir($sFolder);
        }
    }
}
