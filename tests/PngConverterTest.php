<?php

declare(strict_types=1);

namespace kim\present\converter\png\tests;

use kim\present\converter\png\PngConverter;
use PHPUnit\Framework\TestCase;
use pocketmine\network\mcpe\protocol\types\skin\SkinImage;
use RuntimeException;
use function chr;
use function file_get_contents;
use function ord;
use function round;
use function str_repeat;
use function imagecolorallocate;
use function imagecolorallocatealpha;
use function imagecolorat;
use function imagecreate;
use function imagecreatetruecolor;
use function imagepng;
use function imagesetpixel;
use function sys_get_temp_dir;
use function tempnam;
use function unlink;

final class PngConverterTest extends TestCase{
    /** 2x1 image: an opaque red pixel and a fully transparent one */
    private function sampleSkin() : SkinImage{
        return new SkinImage(1, 2, chr(255) . chr(0) . chr(0) . chr(255) . chr(0) . chr(0) . chr(0) . chr(0));
    }

    public function testSkinImageToPixels() : void{
        $image = PngConverter::toPng($this->sampleSkin());
        self::assertSame(2, \imagesx($image));
        self::assertSame(1, \imagesy($image));
        self::assertSame(0x00FF0000, imagecolorat($image, 0, 0)); // opaque red
        self::assertSame(127, (imagecolorat($image, 1, 0) >> 24) & 0x7F); // transparent
    }

    public function testRoundTrip() : void{
        $skin = $this->sampleSkin();
        $back = PngConverter::toSkinImage(PngConverter::toPng($skin));
        self::assertSame($skin->getWidth(), $back->getWidth());
        self::assertSame($skin->getHeight(), $back->getHeight());
        self::assertSame($skin->getData(), $back->getData());
    }

    public function testOpaqueAlphaIs255() : void{
        $image = imagecreatetruecolor(1, 1);
        imagesetpixel($image, 0, 0, imagecolorallocate($image, 10, 20, 30));
        self::assertSame(chr(10) . chr(20) . chr(30) . chr(255), PngConverter::toSkinImage($image)->getData());
    }

    public function testHalfTransparentRoundTrips() : void{
        $image = imagecreatetruecolor(1, 1);
        \imagealphablending($image, false);
        imagesetpixel($image, 0, 0, imagecolorallocatealpha($image, 1, 2, 3, 64));
        $data = PngConverter::toSkinImage($image)->getData();
        self::assertSame(1, \ord($data[0]));
        self::assertSame(126, \ord($data[3]));

        $back = PngConverter::toPng(new SkinImage(1, 1, $data));
        self::assertSame(64, (imagecolorat($back, 0, 0) >> 24) & 0x7F);
    }

    public function testPaletteImage() : void{
        $image = imagecreate(2, 1);
        imagecolorallocate($image, 0, 0, 0); // background (index 0)
        $green = imagecolorallocate($image, 0, 255, 0);
        imagesetpixel($image, 1, 0, $green);
        self::assertSame(
            chr(0) . chr(0) . chr(0) . chr(255) . chr(0) . chr(255) . chr(0) . chr(255),
            PngConverter::toSkinImage($image)->getData()
        );
    }

    public function testFromFile() : void{
        $path = tempnam(sys_get_temp_dir(), "png");
        try{
            imagepng(PngConverter::toPng($this->sampleSkin()), $path);
            self::assertSame($this->sampleSkin()->getData(), PngConverter::toSkinImageFromFile($path)->getData());
        }finally{
            @unlink($path);
        }
    }

    public function testFromMissingFile() : void{
        $this->expectException(RuntimeException::class);
        PngConverter::toSkinImageFromFile(sys_get_temp_dir() . "/does-not-exist.png");
    }
    public function testEveryGdAlphaMapsLikeTheFormula() : void{
        $image = imagecreatetruecolor(128, 1);
        \imagealphablending($image, false);
        for($gdAlpha = 0; $gdAlpha <= 127; ++$gdAlpha){
            imagesetpixel($image, $gdAlpha, 0, ($gdAlpha << 24) | 0x102030);
        }
        $data = PngConverter::toSkinImage($image)->getData();
        for($gdAlpha = 0; $gdAlpha <= 127; ++$gdAlpha){
            self::assertSame(chr(0x10) . chr(0x20) . chr(0x30), \substr($data, $gdAlpha * 4, 3));
            self::assertSame((int) round((127 - $gdAlpha) * 255 / 127), ord($data[$gdAlpha * 4 + 3]), "GD alpha $gdAlpha");
        }
    }

    public function testEverySkinAlphaMapsLikeTheFormula() : void{
        $data = "";
        for($alpha = 0; $alpha <= 255; ++$alpha){
            $data .= chr(0xAB) . chr(0xCD) . chr(0xEF) . chr($alpha);
        }
        $image = PngConverter::toPng(new SkinImage(1, 256, $data));
        for($alpha = 0; $alpha <= 255; ++$alpha){
            $color = imagecolorat($image, $alpha, 0);
            self::assertSame(0xABCDEF, $color & 0xFFFFFF);
            self::assertSame(127 - (int) round($alpha * 127 / 255), ($color >> 24) & 0x7F, "skin alpha $alpha");
        }
    }

    public function testPixelOrderOnALargeImage() : void{
        $data = "";
        for($y = 0; $y < 64; ++$y){
            for($x = 0; $x < 64; ++$x){
                $data .= chr($x) . chr($y) . chr(($x * $y) & 0xFF) . chr(($x + $y) % 2 === 0 ? 255 : 0);
            }
        }
        $skin = new SkinImage(64, 64, $data);
        $image = PngConverter::toPng($skin);
        self::assertSame(0x00050700 | ((5 * 7) & 0xFF), imagecolorat($image, 5, 7) & 0xFFFFFF);
        self::assertSame($data, PngConverter::toSkinImage($image)->getData());
    }

    public function testPaletteImageWithAlpha() : void{
        $image = imagecreate(3, 2);
        $transparent = imagecolorallocatealpha($image, 0, 0, 0, 127); // background (index 0)
        $half = imagecolorallocatealpha($image, 200, 100, 50, 64);
        imagesetpixel($image, 1, 0, $half);
        imagesetpixel($image, 2, 1, $half);
        $pixel = [chr(0) . chr(0) . chr(0) . chr(0), chr(200) . chr(100) . chr(50) . chr(126)];
        self::assertSame(
            $pixel[0] . $pixel[1] . $pixel[0] . $pixel[0] . $pixel[0] . $pixel[1],
            PngConverter::toSkinImage($image)->getData()
        );
    }

    public function testFromString() : void{
        $path = tempnam(sys_get_temp_dir(), "png");
        try{
            imagepng(PngConverter::toPng($this->sampleSkin()), $path);
            self::assertSame($this->sampleSkin()->getData(), PngConverter::toSkinImageFromString(file_get_contents($path))->getData());
        }finally{
            @unlink($path);
        }
    }

    public function testFromInvalidString() : void{
        $this->expectException(RuntimeException::class);
        PngConverter::toSkinImageFromString("not an image");
    }

    public function testFromEmptyString() : void{
        $this->expectException(RuntimeException::class);
        PngConverter::toSkinImageFromString("");
    }

    public function testIsValidSkinSize() : void{
        self::assertTrue(PngConverter::isValidSkinSize(imagecreatetruecolor(64, 32)));
        self::assertTrue(PngConverter::isValidSkinSize(imagecreatetruecolor(64, 64)));
        self::assertTrue(PngConverter::isValidSkinSize(new SkinImage(128, 128, str_repeat("\0", 128 * 128 * 4))));
        self::assertFalse(PngConverter::isValidSkinSize(imagecreatetruecolor(32, 32)));
        self::assertFalse(PngConverter::isValidSkinSize($this->sampleSkin()));
    }
}
