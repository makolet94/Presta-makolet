<?php
/**
 * SORA CAISSE POS
 *
 * @author    Sora Websoft SARL <support@sora-websoft.com>
 * @copyright 2012-2024 Sora Websoft SARL
 * @license   Copyright (c) SARL Sora Websoft
 */
require_once _PS_MODULE_DIR_ . 'soracaissepos/core/SoraposCoreCache.php';
/**
 * Class SoraposCore CORE
 */
class SoraposCoreAutoload
{
    private static $mnane    = null;
    private static $instance = null;
    private $legacyClasses   = [];

    public static function getInstance($name)
    {
        if (self::$instance === null) {
            self::$instance = new self($name);
        }
        return self::$instance;
    }

    private function __construct($name)
    {
        self::$mnane = $name;

        $class_index_legacy = SoraposCoreCache::get('class_index_legacy');
        $cacheTimeInMinutes = 60; // 1 hour
        if (empty($class_index_legacy) || !SoraposCoreCache::isValid('class_index_legacy', $cacheTimeInMinutes)) {
            $legacyClasses = [];
            $this->getlegacyClasses('/', $legacyClasses);
            $this->legacyClasses = $legacyClasses;
            SoraposCoreCache::save('class_index_legacy', $this->legacyClasses);
        } else {
            $this->legacyClasses = $class_index_legacy;
        }

        $class_index = SoraposCoreCache::get('class_index');
        if (empty($class_index) || !SoraposCoreCache::isValid('class_index', $cacheTimeInMinutes)) {
            SoraposCoreCache::clear('class_index');
        }
    }

    public function autoload($class)
    {
        $classtolower = strtolower($class);

        $aTargets = [
            [
                'prefix'   => 'Soraposcore',
                'autoload' => 'autoloadCoreClass'
            ],
            [
                'prefix'   => 'Sorapos',
                'autoload' => 'autoloadClientClass'
            ],
            [
                'prefix'   => 'Pos',
                'autoload' => 'autoloadLegacyClass'
            ]
        ];

        foreach ($aTargets as $t) {
            $len     = strlen($t['prefix']);
            $sPrefix = ucfirst(substr($classtolower, 0, $len));
            $sClass  = ucfirst(substr($class, $len));

            if ($sPrefix == $t['prefix']) {
                if (method_exists($this, $t['autoload'])) {
                    $this->{$t['autoload']}($sPrefix, $sClass);
                    break;
                } else {
                    // todo error
                }
            }
        }
    }

    private function autoloadCoreClass($sPrefix, $sClass)
    {
        $file = _PS_MODULE_DIR_ . self::$mnane . '/core/SoraposCore' . $sClass . '.php';
        if (file_exists($file)) {
            require_once $file;
            return;
        }

        $this->logAutoloadException($sPrefix . $sClass);
    }

    private function autoloadClientClass($sPrefix, $sClass)
    {
       /* $file = $this->getFromClassIndex($sPrefix . $sClass);

        if (!empty($file)) {
            if (file_exists($file)) {
                require_once $file;
                return;
            } else {
                SoraposCoreCache::clear('class_index');
            }
        }*/

        $aSubDir = ['ps8' => '8.0.0', 'ps17' => '1.7.0.0', 'ps16' => '1.5.0.0', 'addons' => null];
        foreach ($aSubDir as $sDir => $sVersion) {
            if (!empty($sVersion)) {
                if (version_compare(_PS_VERSION_, $sVersion, '>=')) {
                    $file = _PS_MODULE_DIR_ . self::$mnane . '/classes/' . $sDir . '/' . $sPrefix . $sClass . '.php';
                    if (file_exists($file)) {
                        $this->addToClassIndex($sPrefix . $sClass, $file);
                        require_once $file;
                        return;
                    }
                }
            } else {
                $file = _PS_MODULE_DIR_ . self::$mnane . '/classes/' . $sDir . '/' . $sPrefix . $sClass . '.php';
                if (file_exists($file)) {
                    $this->addToClassIndex($sPrefix . $sClass, $file);
                    require_once $file;
                    return;
                }
            }
        }

        $file = _PS_MODULE_DIR_ . self::$mnane . '/classes/' . $sPrefix . $sClass . '.php';
        if (file_exists($file)) {
            $this->addToClassIndex($sPrefix . $sClass, $file);
            require_once $file;
            return;
        }

        $this->logAutoloadException($sPrefix . $sClass);
    }

    private function autoloadLegacyClass($sPrefix, $sClass)
    {
        if (in_array($sPrefix . $sClass, $this->legacyClasses)) {
            $sNewPrefix = 'Sorapos';
            $this->autoloadClientClass($sNewPrefix, $sClass);
            class_alias($sNewPrefix . $sClass, $sPrefix . $sClass);
        }
    }

    private function addToClassIndex($sClassName, $sFile)
    {
        $class_index              = SoraposCoreCache::get('class_index');
        if (empty($class_index)) {
            $class_index = [];
        }
        $class_index[$sClassName] = $sFile;
        SoraposCoreCache::save('class_index', $class_index);
    }

    private function getFromClassIndex($sClassName)
    {
        $class_index = SoraposCoreCache::get('class_index');

        if(isset($class_index[$sClassName])) {
            return $class_index[$sClassName];
        }
    }

    private function getlegacyClasses($sURI, &$res)
    {
        $aScan = scandir(_PS_MODULE_DIR_ . self::$mnane . '/classes' . $sURI);
        foreach ($aScan as $value) {
            if ($value == '.' || $value == '..') {
                continue;
            }
            if (is_dir(_PS_MODULE_DIR_ . self::$mnane . '/classes/' . $value)) {
                $this->getlegacyClasses('/' . $value, $res);
            }
            if (substr($value, 0, 7) == 'Sorapos') {
                $className = 'Pos' . substr($value, 7, -4);
                if (!in_array($className, $res)) {
                    $res[] = $className;
                }
            }
        }
    }

    private function logAutoloadException($sClassname)
    {
        SoraposCoreCache::clear('class_index');
        SoraposCoreCache::clear('class_index_legacy');
        $sMessage = '[CRITICAL] SORA CAISSE POS Exception - [' . date('Y-m-d H:i:s') . '] - ';
        $sMessage .= '[' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI'] . '] - ';
        $sMessage .= 'Fail to load class : ' . $sClassname;

        $file = fopen(_PS_MODULE_DIR_ . self::$mnane . "/secure/log/exception_" . date('Y-m-d') . ".txt", "a+");
        fwrite($file, $sMessage . "|\n\n");
        fclose($file);

        print_r($sMessage);
        die;
    }
}
