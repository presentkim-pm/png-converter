<?php

/**
 *
 *  ____                           _   _  ___
 * |  _ \ _ __ ___  ___  ___ _ __ | |_| |/ (_)_ __ ___
 * | |_) | '__/ _ \/ __|/ _ \ '_ \| __| ' /| | '_ ` _ \
 * |  __/| | |  __/\__ \  __/ | | | |_| . \| | | | | | |
 * |_|   |_|  \___||___/\___|_| |_|\__|_|\_\_|_| |_| |_|
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the MIT License. see <https://opensource.org/licenses/MIT>.
 *
 * @author  PresentKim (debe3721@gmail.com)
 * @link    https://github.com/PresentKim
 * @license https://opensource.org/licenses/MIT MIT License
 *
 *   (\ /)
 *  ( . .) ♥
 *  c(")(")
 *
 * @noinspection PhpUnused
 */

declare(strict_types=1);

namespace kim\present\converter\png;

use GdImage;
use pocketmine\network\mcpe\protocol\types\skin\SkinData;
use pocketmine\network\mcpe\protocol\types\skin\SkinImage;
use RuntimeException;
use function chr;
use function imagealphablending;
use function imagecolorat;
use function imagecolorsforindex;
use function imagecreatefrompng;
use function imagecreatetruecolor;
use function imageistruecolor;
use function imagesavealpha;
use function imagesetpixel;
use function imagesx;
use function imagesy;
use function intdiv;
use function round;
use function strlen;
use function unpack;

final class PngConverter{
    private function __construct(){
    }

    /**
     * Converts a GD image to a SkinImage (RGBA, 4 bytes per pixel).
     * The image is left untouched; it is not destroyed.
     */
    public static function toSkinImage(GdImage $image) : SkinImage{
        $height = imagesy($image);
        $width = imagesx($image);
        $trueColor = imageistruecolor($image);

        $skinData = "";
        for($y = 0; $y < $height; $y++){
            for($x = 0; $x < $width; $x++){
                $color = imagecolorat($image, $x, $y);
                if($color === false){
                    throw new RuntimeException("Failed to read the pixel at ($x, $y)");
                }
                if($trueColor){
                    $gdAlpha = ($color >> 24) & 0x7F;
                    $r = ($color >> 16) & 0xFF;
                    $g = ($color >> 8) & 0xFF;
                    $b = $color & 0xFF;
                }else{
                    // palette image : the value is an index into the palette
                    ["red" => $r, "green" => $g, "blue" => $b, "alpha" => $gdAlpha] = imagecolorsforindex($image, $color);
                }
                $skinData .= chr($r) . chr($g) . chr($b) . chr(self::gdAlphaToByte($gdAlpha));
            }
        }
        return new SkinImage($height, $width, $skinData);
    }

    /** @throws RuntimeException if the file is not a readable PNG */
    public static function toSkinImageFromFile(string $filepath) : SkinImage{
        $resource = @imagecreatefrompng($filepath);
        if($resource === false){
            throw new RuntimeException("Failed to read $filepath");
        }

        return self::toSkinImage($resource);
    }

    /** Converts a SkinImage to a transparent-capable true color GD image. */
    public static function toPng(SkinImage $skinImage) : GdImage{
        $width = $skinImage->getWidth();
        $height = $skinImage->getHeight();
        $image = imagecreatetruecolor($width, $height);
        if($image === false){
            throw new RuntimeException("Failed to create a {$width}x{$height} image");
        }
        // Write the pixels as they are, instead of blending them with the (transparent) background
        imagealphablending($image, false);
        imagesavealpha($image, true);

        $data = $skinImage->getData();
        for($offset = 0, $length = strlen($data), $index = 0; $offset < $length; $offset += 4, ++$index){
            $pixel = unpack("C4", $data, $offset);
            $color = (self::byteToGdAlpha($pixel[4]) << 24) | ($pixel[1] << 16) | ($pixel[2] << 8) | $pixel[3];
            imagesetpixel($image, $index % $width, intdiv($index, $width), $color);
        }
        return $image;
    }

    public static function toPngFromSkinData(SkinData $skinData) : GdImage{
        return self::toPng($skinData->getSkinImage());
    }

    /** GD alpha is 0 (opaque) to 127 (transparent), skin alpha is 255 (opaque) to 0 (transparent) */
    private static function gdAlphaToByte(int $gdAlpha) : int{
        return (int) round((127 - $gdAlpha) * 255 / 127);
    }

    private static function byteToGdAlpha(int $alpha) : int{
        return 127 - (int) round($alpha * 127 / 255);
    }
}
