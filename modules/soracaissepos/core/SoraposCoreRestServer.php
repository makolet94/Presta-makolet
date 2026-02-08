<?php
/**
 * SORA CAISSE POS
 *
 * @author    Sora Websoft SARL <support@sora-websoft.com>
 * @copyright 2012-2024 Sora Websoft SARL
 * @license   Copyright (c) SARL Sora Websoft
 */

/**
 * Class SoraposCoreRestServer version 4
 */
class SoraposCoreRestServer
{

    private $bCrypt = true;

    const CIPHER = 'aes-256-cbc';

    /**
     * Clé X_TOKEN accès WebService
     * @var string $wskey
     */
    private $wskey = '';

    /**
     * Clé de salage pour l'encryption / descryption des données du Webservice
     * @var string cryptSalt
     */
    private $cryptSalt = '';

    /**
     * Content type pour les appels Webservices
     * @var string $content_type
     */
    public $content_type = "application/json";

    /**
     * Tableau de requêtes
     * @var array $request
     */
    public $request = array(); //

    /**
     * Code retour HTTP
     * @var integer $code
     */
    private $code = 200;

    private $debugMode                 = false;
    private $debugEmulateRequestMethod = null;
    private $debugRequest              = [];

    /**
     * Protocol URL du webservice
     * @var string $protocol
     */
    //private $protocol = 'https';

    /**
     * URL du webservice sans protocol

     * @var string $url
     */
    //private $url = '';

    /**
     * Methode des appels
     * @var string $method
     */
    // private $method = 'POST';

    /**
     * Mode webservice
     * 0 = CURL
     * 1 = FILE GET CONTENTS
     * @var integer $mode
     */
    // private $mode = 0;

    /**
     * Initialisation des variables nécessaires au fonctionnement
     * @author SRE
     * @since version 3.0
     * @param void
     * @return void
     */
    public function start($sSalt = null, $xtoken = null, $bCrypt = true)
    {
        $this->setCrypt($bCrypt);

        if (!empty($this->bCrypt) && !empty($sSalt)) {
            $this->setWsSalt($sSalt);
        }

        $this->setWsKey($xtoken);

        $this->inputs();
    }

    public function setCrypt($bCrypt)
    {
        $this->bCrypt = (bool) $bCrypt;
    }

    public function setWsSalt($salt)
    {
        $this->cryptSalt = $salt;
    }

    public function setWsKey($key)
    {
        $this->wskey = $key;
    }

    public function setDebugMode($mode)
    {
        $this->debugMode = $mode;
    }

    /* public function setProtocol($protocol)
    {
    $aProtocol = ['https://', 'http://'];

    if (!in_array(strtolower($protocol), $aProtocol)) {
    $protocol = 'https://';
    }

    $this->protocol = strtolower($protocol);
    } */

    /* public function setURL($sURL)
    {
    if (stripos($sURL, 'https://') !== false) {
    $sURL = str_replace('https://', '', $sURL);
    } elseif (stripos($sURL, 'http://') !== false) {
    $sURL = str_replace('http://', '', $sURL);
    }

    $this->url = $sURL;
    } */

    /* public function setMethod($method)
    {
    $aMethod = ['POST', 'GET', 'DELETE', 'PUT'];

    if (!in_array(strtoupper($method), $aMethod)) {
    $method = 'POST';
    }

    $this->method = strtoupper($method);
    } */

    /* public function setMode($mode)
    {
    $aMode = [0, 1];

    if (!in_array($mode, $aMode)) {
    $mode = 1;
    }

    $this->mode = (int)$mode;
    } */

    /**
     * Récupère le REFERER HTTP
     * @author SRE
     * @since version 3.0
     * @param void
     * @return string
     */
    /* public function getReferer()
    {
    // return $_SERVER['HTTP_REFERER'];
    return filter_input(INPUT_SERVER, 'HTTP_REFERER');
    } */

    /**
     * Récupère le REQUEST METHOD
     * @author SRE
     * @since version 3.0
     * @param void
     * @return string
     */
    public function getRequestMethod()
    {
        if (!empty($this->debugEmulateRequestMethod)) {
            return $this->debugEmulateRequestMethod;
        }
        return $_SERVER['REQUEST_METHOD'];
    }

    /* public function AuthConnection()
    {
    if (empty($this->wskey)) {
    return true;
    }

    $HTTP_X_TOKEN = filter_input(INPUT_SERVER, 'HTTP_X_TOKEN');

    if (isset($HTTP_X_TOKEN)) {
    unset($_SERVER['HTTP_X_TOKEN']);
    }

    if (empty($HTTP_X_TOKEN) || $HTTP_X_TOKEN != $this->wskey) {

    $this->code = 403;
    $sMessage = $this->getStatusMessage();

    if ($this->mode == 1) {
    $this->code = 200;
    }

    $this->sendErrorResponse($sMessage, $this->code);
    }

    return true;
    } */

    /**
     * Récupère la définition d'un code retour HTTP
     * @author SRE
     * @since version 3.0
     * @param void
     * @return string
     */
    private function getStatusMessage()
    {
        $status = array(
            100 => 'Continue',
            101 => 'Switching Protocols',
            200 => 'OK',
            201 => 'Created',
            202 => 'Accepted',
            203 => 'Non-Authoritative Information',
            204 => 'No Content',
            205 => 'Reset Content',
            206 => 'Partial Content',
            300 => 'Multiple Choices',
            301 => 'Moved Permanently',
            302 => 'Found',
            303 => 'See Other',
            304 => 'Not Modified',
            305 => 'Use Proxy',
            306 => '(Unused)',
            307 => 'Temporary Redirect',
            400 => 'Bad Request',
            401 => 'Unauthorized',
            402 => 'Payment Required',
            403 => 'Forbidden',
            404 => 'Not Found',
            405 => 'Method Not Allowed',
            406 => 'Not Acceptable',
            407 => 'Proxy Authentication Required',
            408 => 'Request Timeout',
            409 => 'Conflict',
            410 => 'Gone',
            411 => 'Length Required',
            412 => 'Precondition Failed',
            413 => 'Request Entity Too Large',
            414 => 'Request-URI Too Long',
            415 => 'Unsupported Media Type',
            416 => 'Requested Range Not Satisfiable',
            417 => 'Expectation Failed',
            418 => 'I\'m a teapot',
            429 => 'Too Many Requests',
            500 => 'Internal Server Error',
            501 => 'Not Implemented',
            502 => 'Bad Gateway',
            503 => 'Service Unavailable',
            504 => 'Gateway Timeout',
            505 => 'HTTP Version Not Supported',
            902 => 'No such conversation'
        );

        return ($status[$this->code]) ? $status[$this->code] : $status[500];
    }

    /**
     * Assigne les paramètres d'une requête Webservice à une variable de classe
     * @author SRE
     * @since version 3.0
     * @param void
     * @return void
     */
    private function inputs()
    {
        $requestMethod = $this->getRequestMethod();

        switch ($requestMethod) {
            case "POST":
            case "PUT":
                if ($this->debugMode == true) {
                    $this->request = $this->debugRequest;
                } else {
                    parse_str(Tools::file_get_contents("php://input"), $this->request);

                    if ($requestMethod == "POST" && empty($this->request)) {
                        $this->request = $_POST;
                    }
                }

                if (!empty($this->request)) {
                    if (array_key_exists('wstransaction', $this->request)) {
                        $this->request = $this->cleanInputs($this->request);
                    }
                }

                break;

            case "GET":
            case "DELETE":
                $aRequest = $_GET;
                if (!empty($aRequest)) {
                    if (array_key_exists('wstransaction', $aRequest)) {
                        $this->request = $this->cleanInputs($aRequest);
                    }
                }
                break;

            case "HEAD":
            default:
                $this->response('', 405);
                break;
        }
    }

    public function DEBUG_formatParameters($aData)
    {
        $this->debugMode = true;
        if (array_key_exists('wstransaction', $aData)) {

            $this->debugEmulateRequestMethod = "POST";
            $this->debugRequest              = $aData;

            $this->inputs();
        } else {
            $this->request = $aData;
        }
    }

    /**
     * Nettoie le contenu des paramètres récupérés
     * @author SRE
     * @since version 3.0
     * @param mixed $data Paramètres à nettoyer
     * @return mixed Paramètres nettoyés
     */
    private function cleanInputs($data)
    {
        $clean_input = array();

        if (is_array($data)) {
            if ($this->bCrypt == true) {
                foreach ($data as $k => $v) {
                    if ($k == 'wstransaction') {
                        continue;
                    }
                    $dk = $this->decryptWS($k);
                    $cv = $this->cleanInputs($v);
                    $dv = $this->decryptWS($cv);

                    if (!empty($dk)) {
                        $clean_input[$dk] = SoraposTools::jsonDecode($dv, true);
                    }
                }
            } else {
                foreach ($data as $k => $v) {
                    if ($k == 'wstransaction') {
                        continue;
                    }
                    $clean_input[$k] = $this->cleanInputs($v);
                }
            }
        } else {
           /* if (version_compare(phpversion(), '7.4.0', '<')) {
                if (get_magic_quotes_gpc()) {
                    $data = trim(stripslashes($data));
                }
            }*/

            $data        = strip_tags($data);
            $clean_input = trim($data);
        }

        return $clean_input;
    }

    /**
     * Crée un Header HTTP avec le code retour d'une requête Webservice
     * @author SRE
     * @since version 3.0
     * @param void
     * @return void
     */
    private function setHeaders()
    {
        header("HTTP/1.1 " . $this->code . " " . $this->getStatusMessage());
        header("Content-Type:" . $this->content_type);
    }

    /**
     * Traite la réponse d'une requête Webservice
     * @author SRE
     * @since version 3.0
     * @param string $data
     * @param integer $status Code retour
     * @return void
     */
    public function response($data, $status)
    {
        $this->code = (!empty($status) ? $status : 200);
        $this->setHeaders();

        if ($this->bCrypt == true) {
            $data = $this->encryptWS($data);
        }

        echo $this->json($data);
        exit;
    }

    /**
     * Encode en JSON
     * @author SRE
     * @since version 3.0
     * @param string $data
     * @return mixed
     */
    private function json($data)
    {
        //if (is_array($data)) {
        return SoraposTools::jsonEncode($data);
        //}
    }

    private function jsonDecode($data)
    {
        //if (is_array($data)) {
        return SoraposTools::jsonDecode($data, true);
        //}
    }

    /**
     * Envoi la réponse de l'appel webservice
     * @author SRE
     * @since version 3.0
     * @param string $sValue Contenu du résultat de l'appel
     * @param integer $sCode Code retour
     * @param string $sError Contenu de l'erreur si une erreur existe
     * @return mixed
     */
    public function sendResponse($sValue, $sCode = 200, $sError = '')
    {
        $aData = array();

        //$aData['data'] = $sValue;
        $aData['data'] = (is_null($sValue) ? false : $sValue);

        if ($sError) {
            $aData['error'] = $sError;
        }

        $this->response($aData, $sCode);
    }

    /**
     * Envoi une erreur en réponse de l'appel webservice
     * @author SRE
     * @since version 3.0
     * @param string $sValue Contenu du résultat de l'appel
     * @param integer $sCode Code retour
     * @return mixed
     */
    public function sendErrorResponse($sValue, $sCode = 200)
    {
        $aData = array();

        $aData['data']  = '';
        $aData['error'] = $sValue;

        $this->response($aData, $sCode);
    }

    /**
     * Récupère le version de PHP sur le serveur API
     * @author SRE
     * @since version 3.0
     * @param void
     * @return string version de PHP
     */
    public function versionPHP()
    {
        if (!defined('PHP_VERSION_ID')) {
            $version = explode('.', PHP_VERSION);

            define('PHP_VERSION_ID', ($version[0] * 10000 + $version[1] * 100 + $version[2]));
        }

        return PHP_VERSION_ID;
    }

    /**
     * Vérifie si un élément est en JSON
     * @author SRE
     * @since version 3.0
     * @param mixed $value
     * @return bool
     */
    /* public function isJson($value)
    {
    if (is_string($value)) {
    json_decode($value, true);
    return (json_last_error() == JSON_ERROR_NONE);
    }

    return false;
    }
     */

    /**
     * Encrypts string and returns it as a base 64 encoded string.
     *
     * @param $text
     * @return string
     */
    public function encryptWS($text)
    {
        // Get the MD5 hash salt as a key.
        $key = $this->cryptSalt;
        // For an easy iv, MD5 the salt again.
        $iv = $this->_getIv();
        // Encrypt the string.
        $ciphertext = openssl_encrypt($this->json($text), self::CIPHER, $key, /* $options = */OPENSSL_RAW_DATA, $iv);
        // Base 64 encode the encrypted string.
        $encryptedText = base64_encode($ciphertext);

        //$encryptedText = urlencode($ciphertext);
        // Return it.
        return $encryptedText;
    }

    /**
     * Decrypts a base 64 encoded encrypted string back to its original form.
     *
     * @param $encryptedText
     * @return string
     */
    public function decryptWS($encryptedText)
    {
        if (!is_string($encryptedText)) {
            return $encryptedText;
        }
        $key = $this->cryptSalt;
        // Get the iv.
        $iv = $this->_getIv();

        //$encryptedText = urldecode($encryptedText);
        // Decode the encrypted string from base 64.
        $decoded = base64_decode($encryptedText, true);

        // Decrypt the string.
        $decryptedText = openssl_decrypt($decoded, self::CIPHER, $key, /* $options = */OPENSSL_RAW_DATA, $iv);

        // Trim the whitespace from the end.
        $text = rtrim($decryptedText);
        $text = $this->jsonDecode($text);
        // Return it.
        return $text;
    }

    private function _getIv()
    {
        $ivlen = openssl_cipher_iv_length(self::CIPHER);
        return substr(md5($this->cryptSalt), 0, $ivlen);
    }
}
