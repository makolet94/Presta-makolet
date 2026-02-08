<?php

/**
 * SORA CAISSE POS
 *
 * @author    Sora Websoft SARL <support@sora-websoft.com>
 * @copyright 2012-2024 Sora Websoft SARL
 * @license   Copyright (c) SARL Sora Websoft
 */

/**
 * Class SoraposApi
 */
class SoraposApi
{

    private static $instance = null;
    private $clientURL;
    protected $context;
    protected $module;

    public function __construct()
    {
        $this->context = Context::getContext();

        $sUrl = SoraposConfiguration::get('SC_WEBSERVICE_URL');

        if (!empty($sUrl)) {
            $this->clientURL = $sUrl;
        } else {
            $this->clientURL = $this->context->shop->domain . $this->context->shop->physical_uri . $this->context->shop->virtual_uri;
        }

        $this->module = Module::getInstanceByName('soracaissepos');
    }

    public static function getInstance()
    {
        if (is_null(self::$instance)) {
            self::$instance = new SoraposApi();
        }

        return self::$instance;
    }

    public function initConnexion($token, $idEmployee = null, $sMail = '', $idShop = null, $idStore = null)
    {
        $sKey     = Configuration::get('SC_COM_KEY');
        $protocol = false;

        /*
         * rétro compatibilité WS v3
         * pour que Merlin arrive à init la connexion
         */
        if (is_array($token)) {
            if (isset($token['idEmployee'])) {
                $idEmployee = $token['idEmployee'];
            }
            if (isset($token['sMail'])) {
                $sMail = $token['sMail'];
            }
            if (isset($token['idShop'])) {
                $idShop = $token['idShop'];
            }
            if (isset($token['idStore'])) {
                $idStore = $token['idStore'];
            }
            $token = $token['token'];
        }
        /*
         * END rétro compatibilité WS v3
         */

        if (empty($sKey)) {
            if (!Configuration::updateValue('SC_COM_KEY', $token)) {
                return 'error_ecom';
            }
        }

        if (isset($idEmployee) && !empty($idEmployee) && Validate::isInt($idEmployee)) {
            $employee = new Employee((int) $idEmployee);

            if (!empty($employee->id) && (int) $employee->active == 0) {
                unset($employee);
            }
        } elseif (isset($sMail) && !empty($sMail) && Validate::isEmail($sMail)) {
            $employee = new Employee();
            $employee->getByEmail($sMail, null, true);
        }

        if (isset($employee) && !empty($employee->id)) {

            $iLang = new Language($employee->id_lang);
            if (Validate::isLoadedObject($iLang)) {
                $idLang   = $employee->id_lang;
                $sIsoCode = $iLang->iso_code;
            } else {
                $idLang   = $this->context->language->id;
                $sIsoCode = $this->context->language->iso_code;
            }

            if (Validate::isName($employee->firstname) && Validate::isName($employee->lastname)) {
                $protocol = (Configuration::get('PS_SSL_ENABLED') ? 'https://' : 'http://');
                $aData    = array(
                    'ENVIRONMENT' => array(
                        'name'     => 'prestashop',
                        'protocol' => $protocol,
                        'version'  => _PS_VERSION_,
                        'id_lang'  => $idLang,
                        'lang_iso' => $sIsoCode,
                        'ecom_key' => $token
                    ),
                    'CONNECTOR'   => array(
                        'version'   => $this->module->version,
                        'patch_version'   => $this->module->patch_version,
                        'patch_last_check' => SoraposConfiguration::get('PATCH_LAST_CHECK', 0, 0, 0),
                        'integrity' => $this->module->integrity_key
                    ),
                    'EMPLOYEE'    => array(
                        'id'        => $employee->id,
                        'lastname'  => $employee->lastname,
                        'firstname' => $employee->firstname
                    )
                );

                $sStoreURL = '';
                if (isset($idStore) && !empty($idStore)) {
                    $sStoreURL = SoraposConfiguration::get('SC_WEBSERVICE_URL', (int) $idStore);
                }

                if (empty($sStoreURL)) {
                    if (isset($idShop) && !empty($idShop)) {
                        $iShop     = new Shop((int) $idShop);
                        $sStoreURL = $iShop->domain . $iShop->physical_uri . $iShop->virtual_uri;
                    }
                }

                if (!empty($sStoreURL)) {
                    $aData['ENVIRONMENT']['domain']  = Tools::substr($sStoreURL, 0, -1);
                    $aData['ENVIRONMENT']['id_shop'] = (int) $idShop;
                }

                return $aData;
            }
            return 'error_name';
        }
        return 'error_emp';
    }

    public function getEmployeesList()
    {
        return Employee::getEmployees(true);
    }

    public function getAvailableStoreList($sForceDomain = null, $forceIdShop = null)
    {
        if (!empty($sForceDomain)) {
            $oriURL          = $this->clientURL;
            $this->clientURL = $sForceDomain;
            $sKey            = Configuration::get('SC_COM_KEY', null, null, (int) $forceIdShop);
        } else {
            $sKey = Configuration::get('SC_COM_KEY');
        }

        $sStores = $this->callAPI('POST', array(
            'action' => 'getAvailableStoreList',
            'k'      => $sKey,
            'id'     => (int) $this->context->employee->id,
            'd'      => Tools::substr($this->clientURL, 0, -1)
        ), $sKey);

        if (!empty($sForceDomain)) {
            $this->clientURL = $oriURL;
        }

        if (!empty($sStores)) {
            return $sStores;
        }

        return false;
    }

    public function getAvailableShopListByStoreList($aStoreIds)
    {
        $sStores = $this->callAPI('POST', array(
            'action' => 'getAvailableShopListByStoreList',
            'k'      => Configuration::get('SC_COM_KEY'),
            'id'     => (int) $this->context->employee->id,
            'd'      => Tools::substr($this->clientURL, 0, -1),
            'stl'    => serialize($aStoreIds)
        ));

        if (!empty($sStores)) {
            return $sStores;
        }

        return false;
    }

    public function getAddonCommand($sAddon, $sHook, $aStoreIds, $aParams, $idEmployee = 0, $idStore = 0)
    {
        $idLang   = $this->context->language->id;
        $sIsoCode = $this->context->language->iso_code;

        if (!empty($idEmployee)) {
            $this->context->employee = new Employee($idEmployee);

            $iLang = new Language($this->context->employee->id_lang);
            if (Validate::isLoadedObject($iLang)) {
                $idLang   = $this->context->employee->id_lang;
                $sIsoCode = $iLang->iso_code;
            }
        }

        $aDatas = array(
            'action'  => 'externalmodulecommand',
            'k'       => Configuration::get('SC_COM_KEY'),
            'm'       => $sAddon,
            'h'       => $sHook,
            'e'       => (int) $this->context->employee->id,
            's'       => (int) $idStore,
            'd'       => Tools::substr($this->clientURL, 0, -1),
            'stl'     => (!empty($aStoreIds) ? serialize($aStoreIds) : ''),
            'v'       => $this->module->version,
            'i'       => $this->module->integrity_key,
            'env_n'   => 'prestashop',
            'env_v'   => _PS_VERSION_,
            'env_l'   => $idLang,
            'env_iso' => $sIsoCode
        );

        if (!empty($aParams)) {
            $aDatas += $aParams;
        }

        $mResult = $this->callAPI('POST', $aDatas);

        if (!empty($mResult)) {
            return $mResult;
        }

        return false;
    }

    public function setAuth($aParams)
    {
        if (isset($aParams['id_emp']) && !empty($aParams['id_emp']) &&
            isset($aParams['apiurl']) && !empty($aParams['apiurl']) &&
            isset($aParams['auth']) && !empty($aParams['auth'])) {
            //Db::getInstance()->insert('caissepos_users', $aParams, false, true, Db::REPLACE);
            Db::getInstance()->delete('caissepos_users', 'id_emp = ' . (int) $aParams['id_emp']);
            Db::getInstance()->insert('caissepos_users', $aParams);
            return 1;
        }

        return 0;
    }

    public function getAuth($aParams)
    {

        if (isset($aParams['id_emp']) && !empty($aParams['id_emp'])) {
            $sql = 'SELECT `id_emp`, `auth`,`apiurl`
                FROM `' . _DB_PREFIX_ . 'caissepos_users`
                WHERE `id_emp` = ' . (int) $aParams['id_emp'];

            return Db::getInstance()->getRow($sql);
        }
        return false;
    }

    public function unsetAuth($aParams)
    {
        $sWhere = '';

        if (isset($aParams['auth']) && !empty($aParams['auth'])) {
            $sWhere .= 'auth = "' . pSQL($aParams['auth']) . '"';
        }

        if (isset($aParams['id_emp']) && !is_null($aParams['id_emp'])) {

            if (!empty($sWhere)) {
                $sWhere .= ' AND';
            }

            $sWhere .= ' id_emp = ' . (int) $aParams['id_emp'];
        }

        if (!empty($sWhere)) {
            Db::getInstance()->delete('caissepos_users', $sWhere);

            return 1;
        }

        return 0;
    }

    private function callAPI($type, $aData = array(), $sForceKey = null)
    {
        if (!empty($sForceKey)) {
            $sKey = $sForceKey;
        } else {
            $sKey = Configuration::get('SC_COM_KEY');
        }

        if (empty($sKey)) {
            return false;
        }

        $sURL = $this->getAPIUrl();

        if (empty($sURL)) {
            return false;
        }

        $target = 'wsconnector';

        $aQuery = array();
        foreach ($aData as $k => $v) {
            $aQuery[$this->encrypt($k)] = $this->encrypt($v);
        }

        $aHttpQuery = http_build_query($aQuery);

        $ctx = stream_context_create(
            array(
                'http' => array(
                    'method'  => $type,
                    'header'  => "Content-type: application/'json'\r\n" . "Content-Length:" . Tools::strlen($aHttpQuery) .
                    "\r\n" . "x-token:" . $this->module->hash . "\r\n",
                    'content' => $aHttpQuery
                ),
                'ssl'  => array('verify_peer' => false, 'verify_peer_name' => false)
            )
        );

        $mReturn = Tools::file_get_contents($sURL . $target . '/', false, $ctx);

        $removeUtf8BOM = $this->removeUtf8BOM($mReturn);
        if (!empty($removeUtf8BOM)) {
            $return = SoraposTools::jsonDecode($mReturn, true);
            if (isset($return['element']) && !empty($return['element'])) {
                return $this->decrypt($return['element']);
            }
        }
    }

    private function getAPIUrl()
    {
        try {

            $sCurIsoCode = Tools::strtolower(Context::getContext()->language->iso_code);

            $aAuth = $this->getAuth(array('id_emp' => $this->context->employee->id));

            if (empty($aAuth)) {
                //throw new SoraposException('Error while retrieving API URL. No valid connection');
                return false;
            } elseif (empty($aAuth['apiurl'])) {
                //throw new SoraposException('Error while retrieving API URL. No API URL available');
                return false;
            } else {
                $aAPIURL = parse_url($aAuth['apiurl']);

                $aURL = array('domain' => $aAPIURL['host'], 'protocol' => $aAPIURL['scheme'], 'ports' => array(443));

                $checkConnection = $this->checkConnection($aURL, $sCurIsoCode, 'connectionresolver/');

                if ($checkConnection === true) {
                    return $aURL['protocol'] . '://' . $aURL['domain'] . '/' . $sCurIsoCode . '/';
                } else {
                    throw new SoraposException('Error while retrieving API URL. No API server available');
                }
            }
        } catch (SoraposException $e) {
            echo $e->Message();
            die;
        }
    }

    public function getPORTALUrl()
    {
        try {

            $sCurIsoCode = Tools::strtolower(Context::getContext()->language->iso_code);

            $aURL = array(
                'all' => array(
                    array('domain' => 'merlin.soracaisse.com', 'protocol' => 'https', 'ports' => array(443))
                ),
                'fr'  => array(
                    array('domain' => 'merlin.soracaisse.com', 'protocol' => 'https', 'ports' => array(443))
                )
            );

            if (isset($aURL[$sCurIsoCode])) {
                $sURL = $this->getConnection($aURL[$sCurIsoCode], $sCurIsoCode);
            } else {
                $sURL = $this->getConnection($aURL['all'], $sCurIsoCode);
            }

            if (!empty($sURL)) {
                return $sURL;
            } else {
                throw new SoraposException('Error while retrieving API URL. No API server available');
            }
        } catch (SoraposException $e) {
            echo $e->Message();
            die;
        }
    }

    private function getConnection($aURL, $sIsoCode)
    {

        $sURL = '';
        foreach ($aURL as $d) {
            $checkConnection = $this->checkConnection($d, $sIsoCode, 'connectionresolver/');

            if ($checkConnection === true) {
                $sURL = $d['protocol'] . '://' . $d['domain'] . '/?lang=' . $sIsoCode;
                break;
            }
        }

        return $sURL;
    }

    public function getUpdateUrl()
    {
        $aURL = array(
            'url' => array('domain' => 'www.sora-caisse.com', 'protocol' => 'https', 'ports' => array(443))
        );

        foreach ($aURL as $d) {
            $checkConnection = $this->checkConnection($d, '', 'index.php');
            if ($checkConnection == true) {
                return $d['protocol'] . '://' . $d['domain'] . '/';
            }
        }

        return false;
    }

    public function ping()
    {
        $version = SoraposConfiguration::get('VERSION');
        return (!empty($version) ? $version : '0.0.0');
    }

    private function checkConnection($aURL, $sIsocode, $sTarget)
    {
        if (!empty($aURL)) {
            if (function_exists("fsockopen")) {
                $errno  = 0;
                $errstr = '';

                foreach ($aURL['ports'] as $port) {
                    $bSocket = @fsockopen($aURL['domain'], (int) $port, $errno, $errstr, 3);

                    if ($bSocket === false) {
                        if (!empty($sIsocode)) {
                            $sIsocode .= '/';
                        }

                        $checkConnectionByGetContent = $this->checkConnectionByGetContent($aURL['protocol'] . '://' .
                            $aURL['domain'] . '/' . $sIsocode, $sTarget);

                        if ($checkConnectionByGetContent == true) {
                            return true;
                        }

                        return false;
                    }
                }

                return true;
            }
        }

        return false;
    }

    private function checkConnectionByGetContent($sURL, $sTarget)
    {
        $ctx = stream_context_create(array(
            'http' => array('timeout' => 3),
            'ssl'  => array('verify_peer' => false, 'verify_peer_name' => false)
        ));

        $file          = Tools::file_get_contents($sURL . $sTarget, false, $ctx);
        $removeUtf8BOM = $this->removeUtf8BOM($file);
        if (!empty($removeUtf8BOM)) {
            return true;
        }

        return false;
    }

    private function removeUtf8BOM($sString)
    {
        return str_replace("\xEF\xBB\xBF", '', $sString);
    }

    private function encrypt($sString)
    {
        return strtr(base64_encode(SoraposTools::jsonEncode(serialize($sString))), '+/', '-_');
    }

    private function decrypt($sString)
    {
        return unserialize(SoraposTools::jsonDecode(base64_decode(strtr($sString, '-_', '+/'))));
    }
}
