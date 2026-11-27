# Changelog

## 2.1.0 (2026-11-27)

### ⚡ Performance
- `toSkinImage()` and `toPng()` are about 3.5 to 4 times faster (128x128: 2.1 ms → 0.6 ms and 3.4 ms → 0.9 ms
  on PHP 8.3 without JIT). The alpha conversion uses lookup tables, and the pixel data is read and written with a
  single `unpack()` / `pack()` call instead of one per pixel. The output is byte for byte the same as 2.0.0.
- Palette images look up each palette entry once instead of once per pixel (64x64: about 8 times faster).

### ✨ Features
- `toSkinImageFromString(string $data)` converts image data held in memory, e.g. a PNG read from a resource pack.
- `isValidSkinSize(GdImage|SkinImage $image)` tells whether the image is 64x32, 64x64 or 128x128, the sizes
  accepted for a player skin.

## 2.0.0 (2026-11-27)

The Poggit virion version for PocketMine-MP API 4 is kept on the
[`legacy/pmmp-5.44`](https://github.com/presentkim-pm/png-converter/tree/legacy/pmmp-5.44) branch.

### ⚠️ Breaking changes
- Targets [axolotl-pm/PocketMine-MP](https://github.com/axolotl-pm/PocketMine-MP) and **PHP 8.4+**, and requires `ext-gd`.
- Distributed with Composer: the Poggit virion files (`.poggit.yml`, `virion.yml`) are removed.
- The `presentkim-pm/arrayutils` dependency (which no longer exists) is removed; the conversion is done inline.
- GD images are `GdImage` objects since PHP 8: `toSkinImage()` takes a `GdImage`, and `toPng()` / `toPngFromSkinData()`
  return a `GdImage` (never `null`).
- `toSkinImage()` no longer destroys the image it is given.

### 🐛 Fixes
- An opaque pixel got the alpha `254` instead of `255`.
- `toPng()` blended every pixel with the transparent background, which changed semi-transparent colors.
- Palette PNG files were read with the palette index as the color.
- `toSkinImageFromFile()` raised a PHP warning for an unreadable file before throwing.

### 🧪 Tests
- PHPUnit tests and GitHub Actions CI on PHP 8.4 / 8.5.
