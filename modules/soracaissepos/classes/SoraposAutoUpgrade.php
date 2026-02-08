<?php
/**
 * SORA CAISSE POS
 *
 * @author    Sora Websoft SARL <support@sora-websoft.com>
 * @copyright 2012-2024 Sora Websoft SARL
 * @license   Copyright (c) SARL Sora Websoft
 */

/**
 * Class SoraposAutoUpgrade
 */
class SoraposAutoUpgrade extends soracaissepos
{

    private $api;

    public function __construct()
    {
        parent::__construct();
        $this->api = SoraposApi::getInstance();
    }

    public function upgradeSoraCaissePOS($fversion, $integrity, $sversion)
    {
        if (isset($this->integrity_key) && !empty($this->integrity_key) && $this->integrity_key != $integrity) {

            $mSave = $this->saveConnector();

            if ($mSave === true) {
                $updConnector = $this->updateConnector($fversion, $integrity, $sversion);

                if ($updConnector !== true) {
                    return $updConnector;
                }

                SoraposConfiguration::update('VERSION_UPDATED', 0, 0, 0);
                return 'updateok';
            } else {
                return $mSave;
            }
        }

        return 'noupdateavailable';
    }

    private function saveConnector()
    {
        $dumpSQL = $this->dumpSQL();

        if ($dumpSQL === true) {

            $this->cleanOldArchive();
            $dumpFiles = $this->dumpFiles();

            if ($dumpFiles === true) {

                if (file_exists(_PS_MODULE_DIR_ . 'soracaissepos' . DIRECTORY_SEPARATOR . 'save-sql' . DIRECTORY_SEPARATOR)) {

                    $this->deleteFolder('save-sql');
                }
            } else {

                return $dumpFiles;
            }

            return true;
        }

        return $dumpSQL;
    }

    private function dumpFiles()
    {
        $sDir     = _PS_MODULE_DIR_ . 'soracaissepos' . DIRECTORY_SEPARATOR;
        $sTarget  = $sDir;
        $sZipName = 'soracaissepos-' . $this->version . '-save';

        if (is_dir($sDir)) {

            if (class_exists('ZipArchive', false)) {

                $iZip = new ZipArchive();
                $iZip->open($sZipName, ZipArchive::CREATE);

                $aTargetFiles = array_reverse($this->getDirContents($sDir));

                for ($i = 0; $i < count($aTargetFiles); $i++) {

                    $sFolderURI = $sZipName . DIRECTORY_SEPARATOR . str_replace($sDir, '', $aTargetFiles[$i]);

                    if (is_dir($aTargetFiles[$i])) {

                        $iZip->addEmptyDir($sFolderURI);
                    } else {

                        $iZip->addFile($aTargetFiles[$i], $sFolderURI);
                    }
                }

                $iZip->close();
            } else {
                if (!class_exists('PclZip')) {
                    $sPclZipUri = $this->loadPclZipLib();
                    require_once $sPclZipUri;
                }

                $iZip = new PclZip($sZipName);

                $aTargetFiles = array_reverse($this->getDirContents($sDir));

                for ($i = 0; $i < count($aTargetFiles); $i++) {

                    if (!is_dir($aTargetFiles[$i])) {

                        $iZip->add($aTargetFiles[$i], PCLZIP_OPT_REMOVE_PATH, $sDir, PCLZIP_OPT_ADD_PATH, $sZipName);
                    }
                }

                $iZip->privCloseFd();
            }

            if (rename($sZipName, $sTarget . $sZipName . '.zip')) {
                return true;
            }
        } else {
            return 'Not a Dir';
        }

        return false;
    }

    private function getDirContents($sDir, &$aResults = array())
    {
        $files = scandir($sDir);

        foreach ($files as $file) {

            $path = realpath($sDir . DIRECTORY_SEPARATOR . $file);

            if (!is_dir($path)) {

                $aResults[] = $path;
            } elseif (is_dir($path) && !in_array($file, array('.', '..', 'htaccess'))) {

                $this->getDirContents($path, $aResults);
                $aResults[] = $path;
            }
        }

        return $aResults;
    }

    private function cleanOldArchive()
    {
        $sDir   = _PS_MODULE_DIR_ . 'soracaissepos' . DIRECTORY_SEPARATOR;
        $files  = scandir($sDir);
        $oldZip = array();
        if (!empty($files)) {
            foreach ($files as $file) {
                if (preg_match_all("/([s]+[o]+[r]+[a]+[c]+[a]+[i]+[s]+[s]+[e]+[p]+[o]+[s]+[-]+[0-9]+[.]+[0-9]+[.]+[0-9]+[-]+[s]+[a]+[v]+[e]+[.]+[z]+[i]+[p]?)/", $file, $oldZip)) {
                    if (file_exists($sDir . $file)) {
                        unlink($sDir . $file);
                    }
                }
            }
        }

        return true;
    }

    private function deleteFolder($sFolder, $bRecursive = false)
    {
        if (empty($sFolder)) {

            return false;
        }

        if ($bRecursive === false) {

            $sDir = _PS_MODULE_DIR_ . 'soracaissepos' . DIRECTORY_SEPARATOR . $sFolder;
        } else {

            $sDir = $sFolder;
        }

        if (Tools::substr(strrev($sDir), 0, 1) == DIRECTORY_SEPARATOR) {

            $sDir = Tools::substr($sDir, 0, -1);
        }

        if (is_dir($sDir)) {

            $files = scandir($sDir);

            foreach ($files as $file) {

                if ($file != "." && $file != "..") {

                    if (is_dir($sDir . DIRECTORY_SEPARATOR . $file)) {

                        $this->deleteFolder($sDir . DIRECTORY_SEPARATOR . $file, true);
                    } else {

                        unlink($sDir . DIRECTORY_SEPARATOR . $file);
                    }
                }
            }

            reset($files);
            rmdir($sDir);
        }
    }

    private function unzipArchive($sZipFile)
    {
        $sModuleDir = _PS_MODULE_DIR_ . 'soracaissepos' . DIRECTORY_SEPARATOR;
        $sTmpDir    = $sModuleDir . 'soracaissepos' . DIRECTORY_SEPARATOR;

        $bSuccess = false;

        if (!file_exists($sModuleDir)) {

            mkdir($sModuleDir, 0777);
        }

        if (class_exists('ZipArchive', false)) {

            $zip = new ZipArchive();

            if ($zip->open($sZipFile) === true && $zip->extractTo($sModuleDir) && $zip->close()) {

                $bSuccess = true;
            } else {

                $bSuccess = false;
            }
        } else {

            $sPclZipUri = $this->loadPclZipLib();
            require_once $sPclZipUri;
            $zip  = new PclZip($sZipFile);
            $list = $zip->extract(PCLZIP_OPT_PATH, $sModuleDir, PCLZIP_OPT_REPLACE_NEWER);

            foreach ($list as $file) {

                if ($file['status'] != 'ok' && $file['status'] != 'already_a_directory') {
                    $bSuccess = false;
                    break;
                }
            }

            $bSuccess = true;
        }

        if ($bSuccess == true) {

            if (!$this->moveFolder($sTmpDir, $sModuleDir)) {

                $bSuccess = false;
            }
        }

        @unlink($sZipFile);
        $this->deleteFolder('soracaissepos');

        return $bSuccess;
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

    private function moveFolder($src, $dst)
    {
        if (Tools::substr(strrev($src), 0, 1) == DIRECTORY_SEPARATOR) {

            $src = Tools::substr($src, 0, -1);
        }

        if (Tools::substr(strrev($dst), 0, 1) == DIRECTORY_SEPARATOR) {

            $dst = Tools::substr($dst, 0, -1);
        }

        $dir = opendir($src);

        while (false !== ($file = readdir($dir))) {

            if (($file != '.') && ($file != '..')) {

                if (($file != '.') && ($file != '..')) {

                    if (is_dir($src . '/' . $file)) {

                        $this->moveFolder($src . '/' . $file, $dst . '/' . $file);
                    } else {

                        if (!file_exists($dst . '/')) {

                            mkdir($dst . '/', 0755, true);
                        }

                        if (!copy($src . '/' . $file, $dst . '/' . $file)) {

                            ppp($src . '/' . $file . ' ------------------------ ' . $dst . '/' . $file);
                            die;
                        }
                    }
                }
            }
        }

        closedir($dir);

        return true;
    }

    private function dumpSQL()
    {
        $socket = false;
        $port   = false;
        if (strpos(_DB_SERVER_, ':') !== false) {
            list($server, $port) = explode(':', _DB_SERVER_);
            if (is_numeric($port) === false) {
                $socket = $port;
                $port   = false;
            }
        } elseif (strpos(_DB_SERVER_, '/') !== false) {
            $socket = _DB_SERVER_;
        }

        if (!empty($socket)) {
            $iMysqli = new mysqli(null, _DB_USER_, _DB_PASSWD_, _DB_NAME_, null, $socket);
        } elseif (!empty($port)) {
            $iMysqli = new mysqli($server, _DB_USER_, _DB_PASSWD_, _DB_NAME_, $port);
        } else {
            $iMysqli = new mysqli(_DB_SERVER_, _DB_USER_, _DB_PASSWD_, _DB_NAME_);
        }

        if (!empty($iMysqli->connect_errno)) {

            return '(' . $iMysqli->connect_errno . ')' . $iMysqli->connect_error;
        }

        $sDataBaseDir = 'save-sql' . DIRECTORY_SEPARATOR;

        if (file_exists(_PS_MODULE_DIR_ . 'soracaissepos' . DIRECTORY_SEPARATOR . 'save-sql' . DIRECTORY_SEPARATOR)) {

            $this->deleteFolder('save-sql');
        }

        if (!mkdir(_PS_MODULE_DIR_ . 'soracaissepos' . DIRECTORY_SEPARATOR . $sDataBaseDir, 0755, true)) {

            return 'Unable to create temp folder';
        }

        if (!is_writable(_PS_MODULE_DIR_ . 'soracaissepos' . DIRECTORY_SEPARATOR . $sDataBaseDir)) {

            chmod(_PS_MODULE_DIR_ . 'soracaissepos' . DIRECTORY_SEPARATOR . $sDataBaseDir, 077);
        }

        if (!is_writable(_PS_MODULE_DIR_ . 'soracaissepos' . DIRECTORY_SEPARATOR . $sDataBaseDir)) {

            return 'Temp folder is not writable';
        }

        $aShowTables = $iMysqli->query("SHOW TABLES");

        while ($aTable = $aShowTables->fetch_array(MYSQLI_NUM)) {

            if (stripos($aTable[0], 'caissepos_') !== false) {

                $sFilename = $sDataBaseDir . $aTable[0] . '.sql';

                $SQLHeaderDump = $this->createSQLDumpHeader($sFilename);

                if ($SQLHeaderDump !== true) {

                    return $SQLHeaderDump;
                }

                $SQLTableDump = $this->createSQLDumpTableStructure($sFilename, $iMysqli, $aTable[0]);

                if ($SQLTableDump !== true) {

                    return $SQLTableDump;
                }

                $SQLDataDump = $this->createSQLDumpData($sFilename, $iMysqli, $aTable[0]);

                if ($SQLDataDump !== true) {

                    return $SQLDataDump;
                }
            }
        }

        return true;
    }

    private function createSQLDumpHeader($sFileURI)
    {
        $sHeader = "/* -- -----------------------------\n";
        $sHeader .= "-- dump database " . _DB_NAME_ . " from " . date("Y-m-d H:i:s") . " by SORA CAISSE\n";
        $sHeader .= "-- ----------------------------- */\n";

        if (!$this->addToFile($sHeader, $sFileURI)) {

            return 'Unable to write header of database file';
        }

        return true;
    }

    private function createSQLDumpTableStructure($sFileURI, $iMysqli, $sTable)
    {
        $sCreateTable = "/* -- -----------------------------\n";
        $sCreateTable .= "-- create table " . $sTable . "\n";
        $sCreateTable .= "-- ----------------------------- */\n";

        $aCreateTableList = $iMysqli->query("SHOW CREATE TABLE " . $sTable);

        if (!empty($aCreateTableList)) {

            while ($aCreateTable = $aCreateTableList->fetch_array(MYSQLI_NUM)) {

                $sCreateTable .= $aCreateTable[1] . ";\n";
            }

            if (!$this->addToFile($sCreateTable, $sFileURI)) {

                return 'Unable to write Create Table for table: ' . $sTable;
            }
        }
        return true;
    }

    private function createSQLDumpData($sFileURI, $iMysqli, $sTable)
    {
        $aTxtType = array('timestamp', 'date', 'time', 'datetime', 'text', 'varchar', 'char');

        $aDatas = $iMysqli->query("SELECT * FROM " . $sTable);

        $sInsert = "/* -- -----------------------------\n";
        $sInsert .= "--  insert in table " . $sTable . " \n";
        $sInsert .= "-- ----------------------------- */\n";

        if (!$this->addToFile($sInsert, $sFileURI, '')) {

            return array('error' => 'Unable to write Insert Table');
        }

        if (!empty($aDatas)) {

            while ($aTuple = $aDatas->fetch_array(MYSQLI_NUM)) {

                $sInsert = "INSERT INTO `" . $sTable . "` VALUES(";

                //  foreach ($aTuple as $key => $v) {
                foreach (array_keys($aTuple) as $key) {

                    if ($key != 0) {

                        $sInsert .= ", ";
                    }

                    $sFieldType = $this->getSQLTypeByID((int) $aDatas->fetch_field_direct($key)->type);

                    if (empty($sFieldType)) {

                        return 'SQL type is not defined for :' . print_r($aDatas->fetch_fields(), true);
                    }

                    if (in_array($sFieldType, $aTxtType)) {

                        $sInsert .= "'";
                    }

                    $sInsert .= addslashes($aTuple[$key]);

                    if (in_array($sFieldType, $aTxtType)) {

                        $sInsert .= "'";
                    }
                }

                $sInsert .= ");\n";

                if (!$this->addToFile($sInsert, $sFileURI, '')) {

                    return 'Unable to write Insert Data for table: ' . $sTable;
                }
            }
        }

        return true;
    }

    private function getSQLTypeByID($nType)
    {
        $mysqli_data_type_hash = array(
            1   => 'tinyint',
            2   => 'smallint',
            3   => 'int',
            4   => 'float',
            5   => 'double',
            7   => 'timestamp',
            8   => 'bigint',
            9   => 'mediumint',
            10  => 'date',
            11  => 'time',
            12  => 'datetime',
            13  => 'year',
            16  => 'bit',
            252 => 'text',
            253 => 'varchar',
            254 => 'char',
            246 => 'decimal'
        );

        if (isset($mysqli_data_type_hash[$nType])) {

            return $mysqli_data_type_hash[$nType];
        }

        return false;
    }

    private function addToFile($sContent, $sFileURI, $sLineEnding = "\n")
    {
        $file = fopen(_PS_MODULE_DIR_ . 'soracaissepos' . DIRECTORY_SEPARATOR . $sFileURI, "a+");

        if (!$file) {

            return false;
        }

        $sFContent = mb_convert_encoding($sContent, 'UTF-8', 'Windows-1252');

        if (!fwrite($file, $sFContent . $sLineEnding)) {

            return false;
        }

        if (!fclose($file)) {

            return false;
        }

        return true;
    }

    private function updateConnector($fversion, $integrity, $sversion)
    {
        try {

            $sURL = $this->api->getUpdateUrl();

            if ($sURL == false) {
                throw new SoraposException('Error while retrieving update server URL. No update server available');
            }

            if (!isset($integrity) ||
                empty($integrity) ||
                !isset($sversion) ||
                empty($sversion)
            ) {

                throw new SoraposException('Error all parameters are required');
            }
        } catch (SoraposException $e) {

            return $e->Message();
        }

        $aData = array(
            'fversion'  => $fversion,
            'integrity' => $integrity,
            'sversion'  => $sversion
        );

        $aHttpQuery = http_build_query($aData);

        $streamContext = stream_context_create(
            array(
                'http' => array(
                    'method'  => "POST",
                    'header'  => "Content-type: application/zip\r\n" . "Content-Length:" . strlen($aHttpQuery) . "\r\n",
                    'content' => $aHttpQuery
                ),
                'ssl'  => array('verify_peer' => false, 'verify_peer_name' => false)
            )
        );

        try {

            $sUrlFile = $sURL . 'index.php?fc=module&module=swrepository&controller=repository&fromapi=1&integrity='.$integrity;

            $mReturn = Tools::file_get_contents($sUrlFile, false, $streamContext);

            if (!empty($mReturn) && $mReturn != 'error') {

                if (file_put_contents(_PS_MODULE_DIR_ . 'soracaissepos' . DIRECTORY_SEPARATOR .
                    'soracaissepos.zip', $mReturn) !== false) {

                    $UpSQL = $this->updateSQLVersionStepByStep($sURL, $sversion);

                    if ($UpSQL === true) {

                        $UpdFile = $this->unzipArchive(_PS_MODULE_DIR_ . 'soracaissepos' .
                            DIRECTORY_SEPARATOR . 'soracaissepos.zip');

                        if ($UpdFile === true) {

                            return true;
                        } else {

                            throw new SoraposException('Error while unzip Sora Caisse archive');
                        }
                    } else {

                        throw new SoraposException($UpSQL);
                    }
                } else {

                    throw new SoraposException('Error while creating Sora Caisse local archive');
                }
            } else {

                throw new SoraposException('Error while retrieving data from update server: ' . $sURL);
            }
        } catch (SoraposException $e) {

            return $e->Message();
        }
    }

    public function updateSQLVersionStepByStep($sURL, $aSQLFileList)
    {
        $aHttpQuery = http_build_query($aSQLFileList);

        $streamContext = stream_context_create(
            array(
                'http' => array(
                    'method'  => "POST",
                    'header'  => "Content-type: application/txt\r\n" . "Content-Length:" . Tools::strlen($aHttpQuery) . "\r\n",
                    'content' => $aHttpQuery
                ),
                'ssl'  => array('verify_peer' => false, 'verify_peer_name' => false)
            )
        );

        $sURL .= 'index.php?fc=module&module=swrepository&controller=repository&fromapi=1&s=1&integrity=';

        foreach ($aSQLFileList as $file) {

            if ($this->urlFileExists($sURL . $file)) {

                $sSql = Tools::file_get_contents($sURL . $file, false, $streamContext);

                if (!empty($sSql)) {

                    $aToReplace = array('PREFIX_', 'SCVERSION', 'MYSQL_ENGINE');
                    $sSqlR      = str_replace($aToReplace, array(_DB_PREFIX_, $this->version, _MYSQL_ENGINE_), $sSql);
                    $sSql       = preg_split("/;\s*[\r\n]+/", $sSqlR);

                    foreach ($sSql as $query) {

                        if (!Db::getInstance()->Execute(trim($query))) {

                            return 'An error occurred while executing this SQL request : ' . trim($query);
                        }
                    }
                } else {

                    return 'erroretrievesql';
                }
            }
        }

        return true;
    }

    private function urlFileExists($sUrl)
    {
        $headers = get_headers($sUrl);

        if ($headers !== false) {

            if (strpos($headers[0], '200 OK') !== false) {

                return true;
            }
        }

        return false;
    }

    /** 
    @deprecated 3,1,9
     */
    public static function updateStates()
    {
        $sql = 'SELECT COUNT(`id_presta_state`)
                FROM `' . _DB_PREFIX_ . 'caissepos_orders_state`
                WHERE `id_sora_state` = 3 AND `paid` IN(2,3)';

        /* Si la table n'est pas vide c'est que les états existent déjà, donc on passe à la suite */
        if ((int) Db::getInstance()->getValue($sql) > 0) {
            return true;
        }

        $aStatesList = array(
            'cc_closed'   => array(
                'delivery'          => false,
                'color'             => '#00ab7e',
                'shipped'           => true,
                'paid'              => true,
                'id_sora_state'     => 3,
                'id_sora_recall'    => 0,
                'id_sora_transform' => 0,
                'id_sora_paid'      => 2,
                'lang'              => array(
                    'en' => 'Store - Click and Collect completed',
                    'es' => 'Tienda - Click and Collect completada',
                    'fr' => 'Magasin - Click and Collect terminée'
                ),
                'coment'            => 'Click and Collect terminée'
            ),
            'cc_canceled' => array(
                'delivery'          => false,
                'color'             => '#d30023',
                'shipped'           => false,
                'paid'              => false,
                'id_sora_state'     => 3,
                'id_sora_recall'    => 0,
                'id_sora_transform' => 0,
                'id_sora_paid'      => 3,
                'lang'              => array(
                    'en' => 'Store - Click and Collect canceled',
                    'es' => 'Tienda - Click and Collect cancelada',
                    'fr' => 'Magasin - Click and Collect annulée'
                ),
                'coment'            => 'Click and Collect annulée'
            )
        );

        $context = Context::getContext();

        foreach ($aStatesList as $s) {
            $iState               = new OrderState();
            $iState->template     = '';
            $iState->send_email   = false;
            $iState->module_name  = Soracaissepos::$mnane;
            $iState->invoice      = false;
            $iState->unremovable  = true;
            $iState->logable      = false;
            $iState->hidden       = true;
            $iState->deleted      = false;
            $iState->pdf_invoice  = false;
            $iState->pdf_delivery = false;

            foreach (Language::getLanguages(false) as $lang) {
                $iState->name[(int) $lang['id_lang']] = (isset($s['lang'][$lang['iso_code']]) ? $s['lang'][$lang['iso_code']] : $s['lang']['en']);
            }

            $iState->delivery = $s['delivery'];
            $iState->color    = $s['color'];
            $iState->paid     = $s['paid'];
            $iState->shipped  = $s['shipped'];

            if (!$iState->save()) {
                return 'Unable to create state : ' . $iState->name[(int) $context->language->id];
            }

            if (!isset($iState->id) || empty($iState->id)) {
                $iState->id = Db::getInstance()->Insert_ID();
            }

            if (is_writable(_PS_ORDER_STATE_IMG_DIR_)) {
                copy(_PS_MODULE_DIR_ . Soracaissepos::$mnane . '/views/img/logo-state.gif', _PS_ORDER_STATE_IMG_DIR_ . $iState->id . '.gif');
            }

            if (!is_array($s['id_sora_state'])) {
                Db::getInstance()->insert('caissepos_orders_state', array(
                    'id_presta_state'   => (int) $iState->id,
                    'id_sora_state'     => (int) $s['id_sora_state'],
                    'id_sora_recall'    => (int) $s['id_sora_recall'],
                    'id_sora_transform' => (int) $s['id_sora_transform'],
                    'paid'              => (int) $s['id_sora_paid'],
                    'state'             => pSQL($s['coment'])
                ));
            } else {
                for ($i = 0; $i < count($s['id_sora_state']); $i++) {
                    Db::getInstance()->insert('caissepos_orders_state', array(
                        'id_presta_state'   => (int) $iState->id,
                        'id_sora_state'     => (int) $s['id_sora_state'][$i],
                        'id_sora_recall'    => (int) $s['id_sora_recall'][$i],
                        'id_sora_transform' => (int) $s['id_sora_transform'][$i],
                        'paid'              => (int) $s['id_sora_paid'][$i],
                        'state'             => pSQL($s['coment'][$i])
                    ));
                }
            }
        }

        return true;
    }
}
