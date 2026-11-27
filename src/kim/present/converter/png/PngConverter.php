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
use pocketmine\entity\Skin;
use pocketmine\network\mcpe\protocol\types\skin\SkinData;
use pocketmine\network\mcpe\protocol\types\skin\SkinImage;
use RuntimeException;
use function imagealphablending;
use function imagecolorat;
use function imagecolorsforindex;
use function imagecreatefrompng;
use function imagecreatefromstring;
use function imagecreatetruecolor;
use function imageistruecolor;
use function imagesavealpha;
use function imagesetpixel;
use function imagesx;
use function imagesy;
use function in_array;
use function pack;
use function round;
use function unpack;

final class PngConverter{
    /** @var int[]|null GD alpha (0..127) => skin alpha byte (0..255) */
    private static ?array $gdAlphaToByte = null;
    /** @var int[]|null skin alpha byte (0..255) => GD alpha (0..127) */
    private static ?array $byteToGdAlpha = null;

    private function __construct(){
    }

    /**
     * Converts a GD image to a SkinImage (RGBA, 4 bytes per pixel).
     * The image is left untouched; it is not destroyed.
     */
    public static function toSkinImage(GdImage $image) : SkinImage{
        $height = imagesy($image);
        $width = imagesx($image);
        $alphaMap = self::$gdAlphaToByte ??= self::buildGdAlphaToByte();

        // Every pixel is packed as one big-endian RGBA int, then all of them are written by a single pack() call
        $pixels = [];
        if(imageistruecolor($image)){
            // true color : 0xAARRGGBB with a 7-bit GD alpha
            for($y = 0; $y < $height; ++$y){
                for($x = 0; $x < $width; ++$x){
                    $color = imagecolorat($image, $x, $y);
                    $pixels[] = (($color << 8) & 0xFFFFFF00) | $alphaMap[($color >> 24) & 0x7F];
                }
            }
        }else{
            // palette : the value is an index into the palette, each index is looked up once
            $palette = [];
            for($y = 0; $y < $height; ++$y){
                for($x = 0; $x < $width; ++$x){
                    $index = imagecolorat($image, $x, $y);
                    $pixels[] = $palette[$index] ??= self::paletteColor($image, $index, $alphaMap);
                }
            }
        }
        return new SkinImage($height, $width, pack("N*", ...$pixels));
    }

    /** @throws RuntimeException if the file is not a readable PNG */
    public static function toSkinImageFromFile(string $filepath) : SkinImage{
        $image = @imagecreatefrompng($filepath);
        if($image === false){
            throw new RuntimeException("Failed to read $filepath");
        }

        return self::toSkinImage($image);
    }

    /**
     * Converts encoded image data held in memory (e.g. the contents of a PNG file) to a SkinImage.
     * Every format GD can read is accepted.
     *
     * @throws RuntimeException if the data is not a readable image
     */
    public static function toSkinImageFromString(string $data) : SkinImage{
        $image = $data === "" ? false : @imagecreatefromstring($data);
        if($image === false){
            throw new RuntimeException("Failed to read the image data");
        }

        return self::toSkinImage($image);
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

        $alphaMap = self::$byteToGdAlpha ??= self::buildByteToGdAlpha();
        /** @var int[] $pixels 1-indexed big-endian RGBA ints */
        $pixels = unpack("N*", $skinImage->getData());
        $index = 1;
        for($y = 0; $y < $height; ++$y){
            for($x = 0; $x < $width; ++$x){
                $rgba = $pixels[$index++];
                imagesetpixel($image, $x, $y, ($alphaMap[$rgba & 0xFF] << 24) | (($rgba >> 8) & 0xFFFFFF));
            }
        }
        return $image;
    }

    public static function toPngFromSkinData(SkinData $skinData) : GdImage{
        return self::toPng($skinData->getSkinImage());
    }

    /**
     * Returns whether the image has a size accepted for a player skin (64x32, 64x64 or 128x128).
     * The conversion methods accept any size; use this to reject an image before it is used as a skin.
     */
    public static function isValidSkinSize(GdImage|SkinImage $image) : bool{
        if($image instanceof GdImage){
            $width = imagesx($image);
            $height = imagesy($image);
        }else{
            $width = $image->getWidth();
            $height = $image->getHeight();
        }
        return in_array($width * $height * 4, Skin::ACCEPTED_SKIN_SIZES, true);
    }

    /** @param int[] $alphaMap */
    private static function paletteColor(GdImage $image, int $index, array $alphaMap) : int{
        ["red" => $r, "green" => $g, "blue" => $b, "alpha" => $gdAlpha] = imagecolorsforindex($image, $index);
        return ($r << 24) | ($g << 16) | ($b << 8) | $alphaMap[$gdAlpha];
    }

    /**
     * GD alpha is 0 (opaque) to 127 (transparent), skin alpha is 255 (opaque) to 0 (transparent)
     *
     * @return int[]
     */
    private static function buildGdAlphaToByte() : array{
        $map = [];
        for($gdAlpha = 0; $gdAlpha <= 127; ++$gdAlpha){
            $map[$gdAlpha] = (int) round((127 - $gdAlpha) * 255 / 127);
        }
        return $map;
    }

    /** @return int[] */
    private static function buildByteToGdAlpha() : array{
        $map = [];
        for($alpha = 0; $alpha <= 255; ++$alpha){
            $map[$alpha] = 127 - (int) round($alpha * 127 / 255);
        }
        return $map;
    }
}
