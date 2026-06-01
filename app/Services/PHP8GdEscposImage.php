<?php

namespace App\Services;

use Mike42\Escpos\GdEscposImage;
use Mike42\Escpos\EscposImage;
use Exception;

class PHP8GdEscposImage extends GdEscposImage
{
    /**
     * Overridden to support GdImage objects in PHP 8
     */
    public function readImageFromGdResource($im)
    {
        // In PHP 8, GD images are GdImage objects, not resources
        $isValid = is_resource($im) || (is_object($im) && get_class($im) === 'GdImage');
        
        if (!$isValid) {
            throw new Exception("Failed to load image: Invalid GD resource or GdImage object.");
        } elseif (!EscposImage::isGdLoaded()) {
            throw new Exception(__FUNCTION__ . " requires 'gd' extension.");
        }
        
        /* Make a string of 1's and 0's */
        $imgHeight = imagesy($im);
        $imgWidth = imagesx($im);
        $imgData = str_repeat("\0", $imgHeight * $imgWidth);
        for ($y = 0; $y < $imgHeight; $y++) {
            for ($x = 0; $x < $imgWidth; $x++) {
                $cols = imagecolorsforindex($im, imagecolorat($im, $x, $y));
                $greyness = (int)(($cols['red'] + $cols['green'] + $cols['blue']) / 3) >> 7;
                $black = (1 - $greyness) >> ($cols['alpha'] >> 6);
                $imgData[$y * $imgWidth + $x] = $black;
            }
        }
        $this -> setImgWidth($imgWidth);
        $this -> setImgHeight($imgHeight);
        $this -> setImgData($imgData);
    }

    /**
     * Load image from file manually and resize/crop/mask if necessary
     */
    public static function loadFromFile($filename, $maxWidth = 300, $maxHeight = 300, $makeRounded = true) {
        if (!file_exists($filename) || !is_readable($filename)) {
            throw new Exception("File '$filename' does not exist or is not readable.");
        }

        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        switch ($ext) {
            case "png": $im = imagecreatefrompng($filename); break;
            case "jpg":
            case "jpeg": $im = imagecreatefromjpeg($filename); break;
            case "gif": $im = imagecreatefromgif($filename); break;
            case "webp": $im = imagecreatefromwebp($filename); break;
            default: throw new Exception("Image format '$ext' not supported.");
        }

        if (!$im) {
            throw new Exception("Failed to load image from $filename");
        }

        $width = imagesx($im);
        $height = imagesy($im);
        
        // 1. Center Crop to Square if we want it rounded (circular)
        if ($makeRounded) {
            $size = min($width, $height);
            $x = (int)(($width - $size) / 2);
            $y = (int)(($height - $size) / 2);
            
            $cropped = imagecreatetruecolor($size, $size);
            imagecopy($cropped, $im, 0, 0, $x, $y, $size, $size);
            imagedestroy($im);
            $im = $cropped;
            $width = $height = $size;
        }

        // 2. Resize to fit max dimensions
        if ($width > $maxWidth || $height > $maxHeight) {
            $ratio = min($maxWidth / $width, $maxHeight / $height);
            $newWidth = (int)($width * $ratio);
            $newHeight = (int)($height * $ratio);
            
            $resized = imagecreatetruecolor($newWidth, $newHeight);
            
            // Handle transparency/background
            imagealphablending($resized, false);
            imagesavealpha($resized, true);
            $white = imagecolorallocate($resized, 255, 255, 255);
            imagefill($resized, 0, 0, $white);
            
            imagecopyresampled($resized, $im, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);
            imagedestroy($im);
            $im = $resized;
            $width = $newWidth;
            $height = $newHeight;
        }

        // 3. Apply Circular Mask (make it rounded)
        if ($makeRounded) {
            $mask = imagecreatetruecolor($width, $height);
            $maskWhite = imagecolorallocate($mask, 255, 255, 255);
            $maskBlack = imagecolorallocate($mask, 0, 0, 0);
            
            // Fill with white (area to keep)
            imagefill($mask, 0, 0, $maskBlack);
            imagefilledellipse($mask, $width / 2, $height / 2, $width, $height, $maskWhite);
            
            // Apply mask: for every pixel in original, if mask is black, make original white
            for ($y = 0; $y < $height; $y++) {
                for ($x = 0; $x < $width; $x++) {
                    $maskColor = imagecolorat($mask, $x, $y);
                    if ($maskColor === $maskBlack) {
                        imagesetpixel($im, $x, $y, imagecolorallocate($im, 255, 255, 255));
                    }
                }
            }
            imagedestroy($mask);
        }

        $res = new self();
        $res->readImageFromGdResource($im);
        imagedestroy($im);
        return $res;
    }
}
