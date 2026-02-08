<?php

/**
 * SORA CAISSE POS
 *
 * @author    Sora Websoft SARL <support@sora-websoft.com>
 * @copyright 2012-2024 Sora Websoft SARL
 * @license   Copyright (c) SARL Sora Websoft
 */

/**
 * Class SoracaisseposApplicationModuleFrontController
 */
class SoracaisseposApplicationModuleFrontController extends ModuleFrontController
{

    public $context      = null;
    private $scposmodule = null;
    public $auth         = false;

    public function __construct()
    {
        $this->auth = false;
        parent::__construct();

        $this->context     = Context::getContext();
        $this->scposmodule = Module::getInstanceByName('soracaissepos');
    }

    public function initContent()
    {
        return $this->processApi();
    }

    public function processApi()
    {
        if ($sMethod = Tools::getValue('ws')) {
            if ((int) method_exists($this, $sMethod) > 0) {
                return $this->$sMethod();
            }
        }

        header("HTTP/1.1 404 Not Found");
        header("Content-Type:application/json");
        exit;
    }

    public function getslideimage()
    {
        $iSoraposImage = new SoraposImage();

        $iSoraposImage->getSlideImage(Tools::getAllValues());
        exit;
    }

    public function getdatas()
    {
        $ws = new SoraposCoreRestServer();
        $ws->start('bf6f3147ffbccf8d6ee10ac83f816794');

        if (!empty($ws->request) && is_array($ws->request)) {
            $aResponses = [];

            foreach ($ws->request as $k => $data) {
                if (stripos($k, 'params_') !== false) {
                    $mResponse = $this->executeAction($data);
                    if (empty($mResponse)) {
                        $mResponse = 'noresult';
                    }

                    $aResponses[$data['function'] . str_replace('params', '', $k)] = $mResponse;

                }
            }

            if (Tools::getValue('dev') == 'sre') {
                echo '<pre>######################</pre>';
                echo '<pre>Output Results :</pre>';
                echo '<pre>######################</pre>';
            }

            if (empty($aResponses)) {
                if (Tools::getValue('dev') == 'sre') {
                    echo '<pre>Output Result is empty : ' . var_dump($aResponses) . '</pre>';
                    die;
                }
                $ws->sendResponse('noresult');
            } else {
                if (count($aResponses) == 1) {
                    $aResponses = current($aResponses);
                }

                if (Tools::getValue('dev') == 'sre') {
                    echo '<pre>' . print_r($aResponses, true) . '</pre>';
                    die;
                }

                if (empty($aResponses)) {
                    $aResponses = 'noresult';
                }

                $ws->sendResponse($aResponses);
            }
        }

        $ws->sendResponse('noresult');
    }

    private function executeAction($aRequest)
    {
        if (isset($aRequest['origin']) && !empty($aRequest['origin']) &&
            isset($aRequest['typemethod']) && !empty($aRequest['typemethod']) &&
            isset($aRequest['class']) && !empty($aRequest['class']) &&
            isset($aRequest['function']) && !empty($aRequest['function'])) {

            if ($aRequest['origin'] == 'native' || $aRequest['origin'] == 'soracaissepos') {
                if ($aRequest['typemethod'] == 'st' || $aRequest['typemethod'] == 'ob') {
                    $sClass = Tools::ucfirst($aRequest['class']);

                    $aParams = array();
                    ppl($aRequest, _PS_MODULE_DIR_ . $this->scposmodule->name . '/secure/log/', 'ppe', 'webcall', true, 12);

                    if (class_exists($sClass) === true) {
                        $method = $aRequest['function'];

                        if (isset($aRequest['params']) && !empty($aRequest['params'])) {
                            $aParams = $aRequest['params'];
                        }
                        $mResponse = null;
                        if ($aRequest['typemethod'] == 'st') {
                            if (method_exists($sClass, $method) === true) {
                                $mMethod   = [$sClass, $method];
                                $mResponse = call_user_func_array($mMethod, $aParams);
                            }
                        } elseif ($aRequest['typemethod'] == 'ob') {
                            $id = null;

                            if (isset($aRequest['idobject']) && !empty($aRequest['idobject'])) {
                                $id = $aRequest['idobject'];
                            }

                            $iObj = new $sClass($id);

                            if (method_exists($sClass, $method) === true) {
                                $mResponse = call_user_func_array([$iObj, $method], $aParams);
                            }
                        }

                        if (empty($mResponse)) {
                            $mResponse = 0;
                        }

                        return ($mResponse === true ? 1 : $mResponse);
                    }
                }
            }
        }

        return 0;
    }

    /**
     * @deprecated 3.1.7
     * REMOVE AFTER UPDATE RESTAPI LIBS ON MERLIN
     */
    public function getdata()
    {
        $ws = new SoraposRestServer2();
        $ws->start('bf6f3147ffbccf8d6ee10ac83f816794');

        if (isset($ws->request['origin']) && !empty($ws->request['origin']) &&
            isset($ws->request['typemethod']) && !empty($ws->request['typemethod']) &&
            isset($ws->request['class']) && !empty($ws->request['class']) &&
            isset($ws->request['function']) && !empty($ws->request['function'])) {

            if ($ws->request['origin'] == 'native' || $ws->request['origin'] == 'soracaissepos') {
                if ($ws->request['typemethod'] == 'st' || $ws->request['typemethod'] == 'ob') {
                    $sClass  = Tools::ucfirst($ws->request['class']);
                    $aParams = array();
                    ppl($ws->request, _PS_MODULE_DIR_ . '' . $this->scposmodule->name . '/secure/log/', 'ppe', 'webcall', true, 12);
                    if (class_exists($sClass) === true) {
                        $method = $ws->request['function'];

                        if (isset($ws->request['params']) && !empty($ws->request['params'])) {
                            $aParams = $ws->request['params'];
                        }
                        $mResponse = null;
                        if ($ws->request['typemethod'] == 'st') {
                            if (method_exists($sClass, $method) === true) {
                                if ($ws->versionPHP() > 50230) {
                                    $mMethod = $sClass . '::' . $method;
                                } else {
                                    $mMethod = array($sClass, $method);
                                }

                                $mResponse = call_user_func($mMethod, $aParams);
                            }
                        } elseif ($ws->request['typemethod'] == 'ob') {
                            $id = null;

                            if (isset($ws->request['idobject']) && !empty($ws->request['idobject'])) {
                                $id = $ws->request['idobject'];
                            }

                            $iObj = new $sClass($id);

                            if (method_exists($sClass, $method) === true) {
                                $mResponse = call_user_func(array($iObj, $method), $aParams);
                            }
                        }

                        if (empty($mResponse)) {
                            $mResponse = '0';
                        }

                        if (Tools::getValue('dev') == 'sre') {
                            if (function_exists('ppp')) {
                                ppp($mResponse);
                            } else {
                                echo '<pre>' . print_r($mResponse, true) . '</pre>';
                            }
                            die;
                        }
                        $ws->sendResponse($mResponse);
                    }
                }
            }
        }
        $ws->sendResponse(0);
    }
}
