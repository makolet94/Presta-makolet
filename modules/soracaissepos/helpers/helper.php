<?php

if (!function_exists('ppp')) {

    /**
     * FONCTION DE DEBUG : Print un objet PHP (variable / methode, class ...) pour en afficher le contenu
     * @author SRE
     * @since version 3.0
     * @param mixed $object
     * @param bool $kill Si true alors DIE après l'affichage de l'élément
     * @return mixed $object
     */
    function ppp($object, $kill = false)
    {
        echo '<pre style="text-align:left; background-color:white; padding:3px;">';

        if (is_null($object)) {
            echo 'null';
        } elseif (is_bool($object)) {
            if ($object == false) {
                echo 'false';
            } else {
                echo 'true';
            }
        } elseif (empty($object)) {
            echo 'empty';
        } else {
            print_r($object);
        }

        echo '</pre><br />';

        if ($kill) {
            die('END');
        }

        return $object;
    }
}

if (!function_exists('ddd')) {

    /**
     * FONCTION DE DEBUG : ALIAS de ppp avec $kill à true (DIE)
     * @author SRE
     * @since version 3.0
     * @param mixed $object
     * @return mixed
     */
    function ddd($object)
    {
        return ppp($object, true);
    }
}

if (!function_exists('ppe')) {

    /**
     * FONCTION DE DEBUG : ALIAS de ppp avec $kill à true (DIE)
     * @author SRE
     * @since version 3.0
     * @param mixed $object
     * @return mixed
     */
    function ppe($object, $kill = false)
    {
        echo '<pre style="text-align:left; background-color:white; padding:3px;">';

        if (is_null($object)) {
            echo 'null';
        } elseif (is_bool($object)) {
            if ($object == false) {
                echo 'false';
            } else {
                echo 'true';
            }
        } elseif (empty($object)) {
            echo 'empty';
        } else {
            var_export($object);
        }

        echo '</pre><br />';

        if ($kill) {
            die('END');
        }

        return $object;
    }
}

if (!function_exists('dde')) {

    /**
     * FONCTION DE DEBUG : ALIAS de ppe avec $kill à true (DIE)
     * @author SRE
     * @since version 3.0
     * @param mixed $object
     * @return mixed
     */
    function dde($object)
    {
        return ppe($object, true);
    }
}

if (!function_exists('dump')) {

    /**
     * FONCTION DE DEBUG : Dump un objet PHP (variable / methode, class ...) pour en afficher le contenu
     * @author SRE
     * @since version 3.0
     * @param mixed $object
     * @param bool $kill Si true alors DIE après l'affichage de l'élément
     * @return mixed
     */
    function dump($object, $kill = false)
    {
        echo '<pre style="text-align:left; background-color:white; padding:3px;">';
        var_dump($object);
        echo '</pre><br />';

        if ($kill) {
            die('END');
        }

        return $object;
    }
}

if (!function_exists('pumd')) {

    /**
     * FONCTION DE DEBUG : ALIAS de dump avec $kill à true (DIE)
     * @author SRE
     * @since version 3.0
     * @param mixed $object
     * @return mixed
     */
    function pumd($object)
    {
        return dump($object, true);
    }
}

if (!function_exists('is_myip')) {

    function is_myip($sIP)
    {
        if (isset($_SERVER['REMOTE_ADDR']) && !empty($_SERVER['REMOTE_ADDR']) && $_SERVER['REMOTE_ADDR'] == $sIP) {
            return true;
        }
        return false;
    }
}

if (!function_exists('ppl')) {


    function ppl($object, $path = false, $format = '', $name = false, $append = false, $nbDayBeforeDelete = false, $bAddDate = true)
    {
        if (defined('_PS_CORE_DIR_')) {
            $logPath = _PS_CORE_DIR_ . '/log/';
        } else {
            $logPath = false;
        }

        if (empty($object)) {
            if (is_null($object)) {
                $object = 'null';
            } else {
                $object = 'empty';
            }
        }

        if ($format == 'ppp' || (($format != 'dump' && $format != 'ppe') && (is_array($object) || is_object($object)))) {
            $object = print_r($object, true);
        } else if ($format == 'dump') {
            ob_start();
            var_dump($object);
            $object = ob_get_clean();
        } else if ($format == 'ppe') {
            $object = var_export($object, true);
        }

        if (!empty($path) && is_dir($path)) {
            if (substr((string) $path, -1) != '/') {
                $path .= '/';
            }
        } else {
            $path = false;
        }
        if (empty($path)) {
            $path = $logPath;
        }
        if (empty($path) || !file_exists($path)) {
            return false;
        }

        if (is_int($nbDayBeforeDelete)) {
            if ($nbDayBeforeDelete <= 0) {
                $time = 86400;
            } else {
                $time = $nbDayBeforeDelete * 86400;
            }
            $folder = new DirectoryIterator($path);
            if (!empty($folder)) {
                foreach ($folder as $file) {
                    if ($file->isFile() && !$file->isDot() && (time() - $file->getMTime() > ($time))) {
                        unlink($file->getPathname());
                    }
                }
            }
        }

        $log_file_data = $path . (!empty($name) ? (string) $name : 'ppl') . ($bAddDate == true ? '-'.date('Y-m-d') : '') . '.log';
        file_put_contents($log_file_data, ((bool) $append && $bAddDate == true ? date('Y-m-d H:i:s') . "\n" : '') . $object . "\n", ((bool) $append ? FILE_APPEND : 0));
    }
}

if (!function_exists('ppldi')) {

    function ppldi($object, $path = false, $format = '', $name = false, $append = false, $nbDayBeforeDelete = false, $lineTitles = '')
    {
        if (defined('_PS_CORE_DIR_')) {
            $logPath = _PS_CORE_DIR_ . '/log/';
        } else {
            $logPath = false;
        }

        if (empty($object)) {
            if (is_null($object)) {
                $object = 'null';
            } else {
                $object = 'empty';
            }
        }

        if ($format == 'ppp' || (($format != 'dump' && $format != 'ppe') && (is_array($object) || is_object($object)))) {
            $object = print_r($object, true);
        } else if ($format == 'dump') {
            ob_start();
            var_dump($object);
            $object = ob_get_clean();
        } else if ($format == 'ppe') {
            $object = var_export($object, true);
        }

        if (!empty($path) && is_dir($path)) {
            if (substr((string) $path, -1) != '/') {
                $path .= '/';
            }
        } else {
            $path = false;
        }
        if (empty($path)) {
            $path = $logPath;
        }
        if (empty($path) || !file_exists($path)) {
            return false;
        }

        if (is_int($nbDayBeforeDelete)) {
            if ($nbDayBeforeDelete <= 0) {
                $time = 86400;
            } else {
                $time = $nbDayBeforeDelete * 86400;
            }
            $folder = new DirectoryIterator($path);
            if (!empty($folder)) {
                foreach ($folder as $file) {
                    if ($file->isFile() && !$file->isDot() && (time() - $file->getMTime() > ($time))) {
                        unlink($file->getPathname());
                    }
                }
            }
        }

        $log_file_data = $path . (!empty($name) ? (string) $name : 'ppldi-' . date('Y-m-d')) . '.csv';

        if (!file_exists($log_file_data)) {
            file_put_contents($log_file_data, "/!\\ DO NOT RE-IMPORT DATA FROM THIS FILE /!\\ \n", ((bool) $append ? FILE_APPEND : 0));
            if (!empty($lineTitles)) {
                file_put_contents($log_file_data, $lineTitles . ";error;\n", ((bool) $append ? FILE_APPEND : 0));
            }
        }

        file_put_contents($log_file_data, $object . "\n", ((bool) $append ? FILE_APPEND : 0));
    }
}
