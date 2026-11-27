<?php

declare(strict_types=1);

namespace kim\present\converter\png\tests;

use kim\present\converter\png\PngConverter;
use PHPUnit\Framework\TestCase;
use pocketmine\network\mcpe\protocol\types\skin\SkinImage;
use RuntimeException;
use function chr;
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
}
