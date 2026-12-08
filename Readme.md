[![Tests](https://github.com/neos/metadata-extractor/actions/workflows/tests.yml/badge.svg)](https://github.com/neos/metadata-extractor/actions/workflows/tests.yml)
[![Latest Stable Version](https://poser.pugx.org/neos/metadata-extractor/v/stable)](https://poser.pugx.org/neos/metadata-extractor)
[![Total Downloads](https://poser.pugx.org/neos/metadata-extractor/downloads)](https://poser.pugx.org/neos/metadata-extractor)
[![License](https://poser.pugx.org/neos/metadata-extractor/license)](https://poser.pugx.org/neos/metadata-extractor)

# Neos.MetaData.Extractor Package

This package extracts EXIF and IPTC metadata from assets and stores it via `neos/metadata`.

## Installation

Install using composer:

    composer require neos/metadata-extractor

`neos/metadata` is installed automatically.

## Requirements

* PHP 8.4 or newer
* `neos/metadata` 3.x (Neos 8.3 or 8.4) or 4.x (Neos 9.0 or newer)
* `ext-exif`
* `ext-mbstring` (IPTC character set conversion)

## Configuration

Realtime metadata extraction is enabled by default. It runs when an asset is created and when its
resource is replaced. It can be disabled:

```yaml
Neos:
  MetaData:
    Extractor:
      realtimeExtraction:
        enabled: false
```

## Usage

The package extracts IPTC and EXIF metadata from assets using a CLI command:

    ./flow metadata:extract

The extracted values are written for the properties defined in the configuration. This package ships
definitions for the `exif.*` and `iptc.*` properties in `Configuration/Settings.yaml`.

For developers, the package provides the `ExtractorInterface`. Using `isSuitableFor()` the
implementing classes decide if they will be used for a specific resource. The `AbstractExtractor`
implements a check by media type. Just extend and set `$compatibleMediaTypes` to the possible
media type range(s). `extractMetaData()` returns an `ExtractedMetaData` collection; the
`ExtractionManager` collects it and stores the values of configured properties via `MetaDataManager`.

## Extractors

### `ExifExtractor` ([EXIF](http://www.exif.org/))

#### Supported Media Types

* image/jpeg
* image/tiff
* video/jpeg

#### Property prefix

* `exif.`

### `IptcIimExtractor` ([IPTC IIM](https://iptc.org/standards/iim/))

#### Supported Media Types

* application/octet-stream
* application/x-shockwave-flash
* image/bmp
* image/gif
* image/iff
* image/jp2
* image/jpeg
* image/png
* image/psd
* image/tiff
* image/vnd.microsoft.icon
* image/vnd.wap.wbmp
* image/xbm

#### Property prefix

* `iptc.`
