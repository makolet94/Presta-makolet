<?php
/**
 * SORA CAISSE POS
 *
 * @author    Sora Websoft SARL <support@sora-websoft.com>
 * @copyright 2012-2024 Sora Websoft SARL
 * @license   Copyright (c) SARL Sora Websoft
 */

/**
 * Class SoraposCoreFileManager CORE
 */
class SoraposCoreFileManager
{
    public static function readFile($sURI, $filename, $ext = null)
    {
        $aFileContent = [];

        if (empty($ext)) {
            $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        }

        $sFilename = str_ireplace('.' . $ext, '', $filename);

        switch ($ext) {
            case 'csv':
                $CSVfp = fopen(_PS_MODULE_DIR_ . 'soracaissepos/' . $sURI . '/' . $sFilename . '.csv', "r");

                $iso = self::detectFileEncoding(_PS_MODULE_DIR_ . 'soracaissepos/' . $sURI . '/' . $sFilename . '.csv');

                if ($CSVfp !== false) {
                    while (!feof($CSVfp)) {
                        $l = fgetcsv($CSVfp, 0, ";");
                        if (!is_array($l)) {
                            continue;
                        }

                        if (strtolower($iso) != 'utf-8') {
                            foreach ($l as &$sl) {
                                $sl = mb_convert_encoding($sl, 'UTF-8', $iso);
                            }
                        }

                        $tl = implode(',', $l);

                        if (empty($tl) || empty(trim($tl, "\n\r"))) {
                            continue;
                        }
                        $aFileContent[] = $l;
                    }
                    fclose($CSVfp);
                } else {
                    return ['error' => $this->l('The file have an invalid format')];
                }
                break;

            case 'xls':
                require_once _PS_MODULE_DIR_ . 'soracaissepos/lib/simplexls/SimpleXLS.php';
                $xls = SimpleXLS::parseFile(_PS_MODULE_DIR_ . 'soracaissepos/' . $sURI . '/' . $sFilename . 'xls');
                if (!empty($xls)) {
                    $aFileContent = $xls->rows();
                } else {
                    return ['error' => $this->l('The file have an invalid format')];
                }
                break;
            case 'xlsx':
                require_once _PS_MODULE_DIR_ . 'soracaissepos/lib/simplexls/SimpleXLSX.php';
                $xlsx = SimpleXLSX::parseFile(_PS_MODULE_DIR_ . 'soracaissepos/' . $sURI . '/' . $sFilename . 'xlsx');
                if (!empty($xlsx)) {
                    $aFileContent = $xlsx->rows();
                } else {
                    return ['error' => $this->l('The file have an invalid format')];
                }
                break;

            default:
                return ['error' => $this->l('Unable read file format')];
        }

        if (empty($aFileContent)) {
            return ['error' => $this->l('No data available')];
        }

        return $aFileContent;
    }

    public static function detectFileEncoding($filepath)
    {
        $output = array();
        exec('file -i ' . $filepath, $output);
        if (isset($output[0])) {
            $ex = explode('charset=', $output[0]);
            return isset($ex[1]) ? $ex[1] : null;
        }
        return null;
    }

    public static function getDownloadProcess($sUri, $sFileName, $ext)
    {
        $aExt = ['csv', 'log', 'txt'];

        if (in_array($ext, $aExt)) {
            $sPath = _PS_MODULE_DIR_ . 'soracaissepos/' . $sUri . '/' . $sFileName . '.' . $ext;

            if (file_exists($sPath)) {
                header('Content-Description: File Transfer');
                header('Content-Type: application/octet-stream');
                header('Content-Disposition: attachment; filename=' . basename($sPath));
                header('Content-Transfer-Encoding: binary');
                header('Expires: 0');
                header('Cache-Control: must-revalidate, post-check=0, pre-check=0');
                header('Pragma: public');
                header('Content-Length: ' . filesize($sPath));
                readfile($sPath);
                die;
            }
        }
    }

    public static function checkWriteAccessRecursively($dir)
    {
        // Check if the directory exists
        if (!file_exists($dir)) {
            return false;
        }

        // Check if the directory is writable
        if (!is_writable($dir)) {
            return $dir;
        }

        // Check write access for each subdirectory
        $files = array_diff(scandir($dir), ['.', '..']);
        foreach ($files as $file) {
            if (is_dir("$dir/$file")) {
                if (self::checkWriteAccessRecursively("$dir/$file") !== true) {
                    return $dir . $file;
                }
            }
        }

        return true;
    }
}
