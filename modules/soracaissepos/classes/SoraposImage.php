<?php
/**
 * SORA CAISSE POS
 *
 * @author    Sora Websoft SARL <support@sora-websoft.com>
 * @copyright 2012-2024 Sora Websoft SARL
 * @license   Copyright (c) SARL Sora Websoft
 */

/**
 * Class SoraposImage
 */
class SoraposImage
{

    private $aExtension = array();
    private $imgDir     = '';

    public function __construct()
    {
        $this->aExtension = array('jpg', 'jpeg');
        $this->imgDir     = _PS_MODULE_DIR_ . 'soracaissepos/views/img/slides/';
    }

    public function saveImageFromString($imgb64, $idStore)
    {
        if (strstr($imgb64, 'base64')) {
            $data      = explode(',', $imgb64);
            $imageData = base64_decode($data[1]);

            $imageDetail = getimagesizefromstring($imageData);

            if (!empty($imageDetail)) {
                $mime_split = explode('/', $imageDetail['mime']);

                if (isset($mime_split[1]) && in_array($mime_split[1], $this->aExtension)) {
                    $img = imagecreatefromstring($imageData);
                    if (!empty($img)) {
                        $Width  = $imageDetail[0];
                        $Height = $imageDetail[1];

                        $idr = imagecreatetruecolor($Width, $Height);

                        imagefill($idr, 0, 0, imagecolorallocate($idr, 255, 255, 255));
                        imagealphablending($idr, true);
                        imagecopyresampled($idr, $img, 0, 0, 0, 0, $Width, $Height, $Width, $Height);

                        if ($idr != false) {
                            $sImgName = time() . '-' . (int) $idStore;
                            $sImgName .= '.jpg';
                            imagejpeg($idr, $this->imgDir . $sImgName, 90);

                            return true;
                        }
                    }
                }
            }
        }

        return false;
    }

    public function getSlidesList($idStore)
    {
        $aImgList = array();
        $aExcept  = array('.', '..', '.htaccess', 'index.php');

        foreach (scandir($this->imgDir) as $value) {
            $path = realpath($this->imgDir . DIRECTORY_SEPARATOR . $value);

            if (!is_dir($path) && !in_array($value, $aExcept)) {
                if (stripos($value, '-' . (int) $idStore . '.jpg') !== false) {
                    $aImgList[] = [
                        'name' => $value,
                        'info' => getimagesize($path)
                    ];
                }
            }
        }

        return $aImgList;
    }

    public function deleteImageByName($aImgName)
    {

        if (isset($aImgName) && !empty($aImgName)) {
            if (is_array($aImgName)) {
                foreach ($aImgName as $file) {
                    @unlink($this->imgDir . $file . '.jpg');
                }
            } else {
                @unlink($this->imgDir . $aImgName . '.jpg');
            }
            
            return true;
        }
        
        return false;
    }

    public function getSlideImage($aParams)
    {
        if (is_array($aParams) && isset($aParams['imgname']) && !empty($aParams['imgname'])) {

            $type = 'jpg';

            if (file_exists($this->imgDir . $aParams['imgname'] . '.' . $type)) {

                $imageRaw = file_get_contents($this->imgDir . $aParams['imgname'] . '.' . $type);

                header("Content-Type: image/" . $type);
                echo $imageRaw;
                exit;
            }
        }

        echo '';
        exit;
    }

}
