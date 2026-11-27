# Changelog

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
