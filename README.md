<!-- PROJECT BADGES -->
<div align="center">

[![Packagist][packagist-badge]][packagist-url]
[![CI][ci-badge]][ci-url]
[![Stars][stars-badge]][stars-url]
[![License][license-badge]][license-url]

</div>


<!-- PROJECT LOGO -->
<br />
<div align="center">
  <h3>png-converter</h3>
  <p align="center">
    Convert PNG files and GD images to Bedrock <code>SkinImage</code>, and back.

[Packagist][packagist-url] · [Changelog](CHANGELOG.md) · [Report a bug][issues-url] · [Request a feature][issues-url]

  </p>
</div>

```php
$skinImage = PngConverter::toSkinImageFromFile("skin.png");
```

-----

## 🌟 Why png-converter?

Skins travel as raw RGBA bytes (`SkinImage`), while artists work with PNG files.
This library does the pixel conversion, including the alpha channel, which GD and Bedrock store differently.

- **Both directions** : PNG file / GD image to `SkinImage`, `SkinImage` / `SkinData` to a GD image
- **Correct alpha** : GD alpha `0..127` (0 is opaque) is mapped to `0..255`, so an opaque pixel is `255`, not `254`
- **Palette PNGs** : read through the palette instead of treating the index as a color
- **Fast** : lookup tables and one `pack()` / `unpack()` call per image (a 64x64 skin converts in about 0.15 ms)
- **Tested** : on PHP 8.4 / 8.5

-----

## 📦 Installation

```sh
composer require presentkim/png-converter
```

| Requirement | Version                                                           |
|-------------|-------------------------------------------------------------------|
| Server      | [axolotl-pm/PocketMine-MP][axolotl-url] (fork of PocketMine-MP 5) |
| PHP         | **8.4** or newer, with `ext-gd`                                   |

> The Poggit virion for PocketMine-MP API 4 is kept on the
> [`legacy/pmmp-5.44`][legacy-url] branch (no longer maintained).

-----

## 🚀 Quick start

```php
use kim\present\converter\png\PngConverter;

// PNG file -> SkinImage (throws RuntimeException when the file cannot be read)
$skinImage = PngConverter::toSkinImageFromFile($plugin->getDataFolder() . "skin.png");

// PNG data in memory -> SkinImage
$skinImage = PngConverter::toSkinImageFromString($pngBytes);

// GD image -> SkinImage
$skinImage = PngConverter::toSkinImage($gdImage);

// Check the size before using the image as a player skin (64x32, 64x64 or 128x128)
if(!PngConverter::isValidSkinSize($skinImage)){
    throw new \InvalidArgumentException("Unsupported skin size");
}

// SkinImage / SkinData -> GD image, e.g. to save it as a PNG file
$gdImage = PngConverter::toPng($skinImage);
$gdImage = PngConverter::toPngFromSkinData($skinData);
imagepng($gdImage, "skin.png");
```

-----

## 📖 API reference

| Method                                                   | Description                                       |
|----------------------------------------------------------|---------------------------------------------------|
| `toSkinImage(GdImage $image) : SkinImage`                | Convert a GD image (it is not destroyed)          |
| `toSkinImageFromFile(string $filepath) : SkinImage`      | Read a PNG file                                   |
| `toSkinImageFromString(string $data) : SkinImage`        | Read image data in memory (any format GD reads)   |
| `toPng(SkinImage $skinImage) : GdImage`                  | Convert to a true color GD image with alpha       |
| `toPngFromSkinData(SkinData $skinData) : GdImage`        | Convert the skin image of a `SkinData`            |
| `isValidSkinSize(GdImage\|SkinImage $image) : bool`      | Whether the size is accepted for a player skin    |

> GD stores alpha with 7 bits, so a semi-transparent alpha value can change by one step on a round trip.

--------------------------------------------------|---------------------------------------------|
| `toSkinImage(GdImage $image) : SkinImage`        | Convert a GD image (it is not destroyed)    |
| `toSkinImageFromFile(string $filepath) : SkinImage` | Read a PNG file                          |
| `toPng(SkinImage $skinImage) : GdImage`          | Convert to a true color GD image with alpha |
| `toPngFromSkinData(SkinData $skinData) : GdImage`| Convert the skin image of a `SkinData`      |

-----

## 🧪 Development

```sh
composer install --ignore-platform-req='ext-*'
composer test
```

-----

## 📄 License

Distributed under the **MIT** License. See [LICENSE][license-url] for more information.


[packagist-badge]: https://img.shields.io/packagist/v/presentkim/png-converter.svg?style=for-the-badge

[packagist-url]: https://packagist.org/packages/presentkim/png-converter

[ci-badge]: https://img.shields.io/github/actions/workflow/status/presentkim-pm/png-converter/ci.yml?branch=main&style=for-the-badge

[ci-url]: https://github.com/presentkim-pm/png-converter/actions/workflows/ci.yml

[stars-badge]: https://img.shields.io/github/stars/presentkim-pm/png-converter.svg?style=for-the-badge

[license-badge]: https://img.shields.io/github/license/presentkim-pm/png-converter.svg?style=for-the-badge

[stars-url]: https://github.com/presentkim-pm/png-converter/stargazers

[issues-url]: https://github.com/presentkim-pm/png-converter/issues

[license-url]: https://github.com/presentkim-pm/png-converter/blob/main/LICENSE

[legacy-url]: https://github.com/presentkim-pm/png-converter/tree/legacy/pmmp-5.44

[axolotl-url]: https://github.com/axolotl-pm/PocketMine-MP
