<?php

declare(strict_types=1);
namespace Neos\MetaData\Extractor\Domain\Extractor;

/*
 * This file is part of the Neos.MetaData.Extractor package.
 *
 * (c) Contributors of the Neos Project - www.neos.io
 *
 * This package is Open Source Software. For the full copyright and license
 * information, please view the LICENSE file which was distributed with this
 * source code.
 */

use Neos\Flow\Annotations as Flow;
use Neos\Flow\ResourceManagement\Exception as FlowResourceException;
use Neos\Flow\ResourceManagement\PersistentResource as FlowResource;
use Neos\MetaData\Extractor\Converter\CoordinatesConverter;
use Neos\MetaData\Extractor\Converter\DateConverter;
use Neos\MetaData\Extractor\Converter\NumberConverter;
use Neos\MetaData\Extractor\Domain\Dto\ExtractedMetaData;
use Neos\MetaData\Extractor\Exception\ExtractorException;
use Neos\MetaData\Extractor\Specifications\Exif;

/**
 * @see http://www.cipa.jp/std/documents/e/DC-008-Translation-2016-E.pdf Official standard
 */
#[Flow\Scope('singleton')]
class ExifExtractor extends AbstractExtractor
{
    /**
     * @var string[]
     */
    protected static array $compatibleMediaTypes = [
        'image/jpeg',
        'image/tiff',
        'video/jpeg',
    ];

    /**
     * @var array<string, string>
     */
    protected static array $deprecatedOrUnmappedProperties = [
        'GPSVersion' => 'GPSVersionID',
        'ISOSpeedRatings' => 'PhotographicSensitivity',
        'UndefinedTag:0x8830' => 'SensitivityType',
        'UndefinedTag:0x8832' => 'RecommendedExposureIndex',
        'UndefinedTag:0x9010' => 'OffsetTime',
        'UndefinedTag:0x9011' => 'OffsetTimeOriginal',
        'UndefinedTag:0x9012' => 'OffsetTimeDigitized',
        'UndefinedTag:0x9400' => 'Temperature',
        'UndefinedTag:0x9401' => 'Humidity',
        'UndefinedTag:0x9402' => 'Pressure',
        'UndefinedTag:0x9403' => 'WaterDepth',
        'UndefinedTag:0x9404' => 'Acceleration',
        'UndefinedTag:0x9405' => 'CameraElevationAngle',
        'UndefinedTag:0xA430' => 'CameraOwnerName',
        'UndefinedTag:0xA431' => 'BodySerialNumber',
        'UndefinedTag:0xA432' => 'LensSpecification',
        'UndefinedTag:0xA433' => 'LensMake',
        'UndefinedTag:0xA434' => 'LensModel',
        'UndefinedTag:0xA435' => 'LensSerialNumber',
        'UndefinedTag:0xA500' => 'Gamma',
    ];

    /**
     * @var string[]
     */
    protected static array $rationalProperties = [
        'Acceleration',
        'ApertureValue',
        'BrightnessValue',
        'CameraElevationAngle',
        'CompressedBitsPerPixel',
        'DigitalZoomRatio',
        'ExposureBiasValue',
        'ExposureIndex',
        'ExposureTime',
        'FlashEnergy',
        'FNumber',
        'FocalLength',
        'FocalPlaneXResolution',
        'FocalPlaneYResolution',
        'GainControl',
        'Gamma',
        'GPSAltitude',
        'GPSDestBearing',
        'GPSDestDistance',
        'GPSDOP',
        'GPSHPositioningError',
        'GPSImgDirection',
        'GPSSpeed',
        'GPSTrack',
        'Humidity',
        'MaxApertureValue',
        'Pressure',
        'ShutterSpeedValue',
        'SubjectDistance',
        'Temperature',
        'WaterDepth',
        'XResolution',
        'YResolution',
    ];

    /**
     * @var string[]
     */
    protected static array $rationalArrayProperties = [
        'GPSDestLatitude',
        'GPSDestLongitude',
        'GPSLatitude',
        'GPSLongitude',
        'GPSTimeStamp',
        'LensSpecification',
        'PrimaryChromaticities',
        'ReferenceBlackWhite',
        'WhitePoint',
        'YCbCrCoefficients',
    ];

    /**
     * @var string[]
     */
    protected static array $gpsProperties = [
        'GPSDestLatitude',
        'GPSDestLongitude',
        'GPSLatitude',
        'GPSLongitude',
    ];

    /**
     * @var array<string, string>
     */
    protected static array $subSecondProperties = [
        'SubSecTime' => 'DateTime',
        'SubSecTimeDigitized' => 'DateTimeDigitized',
        'SubSecTimeOriginal' => 'DateTimeOriginal',
    ];

    /**
     * @var array<string, string>
     */
    protected static array $timeOffsetProperties = [
        'OffsetTime' => 'DateTime',
        'OffsetTimeDigitized' => 'DateTimeDigitized',
        'OffsetTimeOriginal' => 'DateTimeOriginal',
    ];

    /**
     * @inheritdoc
     */
    public function extractMetaData(FlowResource $resource): ExtractedMetaData
    {
        try {
            $exifData = @\exif_read_data($resource->createTemporaryLocalCopy(), 'EXIF');
        } catch (FlowResourceException $exception) {
            throw new ExtractorException(
                'Could not extract EXIF data from ' . $resource->getFilename(),
                1484059228,
                $exception
            );
        }
        if ($exifData === false) {
            throw new ExtractorException('Could not extract EXIF data from ' . $resource->getFilename(), 1484056779);
        }

        foreach (static::$deprecatedOrUnmappedProperties as $deprecatedOrUnmappedProperty => $newProperty) {
            if (isset($exifData[$deprecatedOrUnmappedProperty])) {
                $exifData[$newProperty] = $exifData[$deprecatedOrUnmappedProperty];
                unset($exifData[$deprecatedOrUnmappedProperty]);
            }
        }

        foreach (static::$rationalProperties as $rationalProperty) {
            $rationalValue = $exifData[$rationalProperty] ?? null;
            if (self::isRationalValue($rationalValue)) {
                $exifData[$rationalProperty] = NumberConverter::convertRationalToFloat($rationalValue);
            }
        }

        foreach (static::$rationalArrayProperties as $rationalArrayProperty) {
            $rationalArrayValue = $exifData[$rationalArrayProperty] ?? null;
            if (\is_array($rationalArrayValue)) {
                // Although defined as an array, some implementations only use one rational
                foreach ($rationalArrayValue as $key => $value) {
                    if (self::isRationalValue($value)) {
                        $rationalArrayValue[$key] = NumberConverter::convertRationalToFloat($value);
                    }
                }
                $exifData[$rationalArrayProperty] = $rationalArrayValue;
            } elseif (self::isRationalValue($rationalArrayValue)) {
                $exifData[$rationalArrayProperty] = NumberConverter::convertRationalToFloat($rationalArrayValue);
            }
        }

        if (isset($exifData['PhotographicSensitivity']) && \is_array($exifData['PhotographicSensitivity'])) {
            $photographicSensitivity = \current($exifData['PhotographicSensitivity']);
            if (self::isRationalValue($photographicSensitivity)) {
                $exifData['PhotographicSensitivity'] = (int)$photographicSensitivity;
            }
        }

        if (isset($exifData['GPSVersionID']) && \is_string($exifData['GPSVersionID'])) {
            $exifData['GPSVersionID'] = NumberConverter::convertBinaryToVersion($exifData['GPSVersionID']);
        }

        if (isset($exifData['GPSAltitudeRef'], $exifData['GPSAltitude'])) {
            $gpsAltitude = $exifData['GPSAltitude'];
            if ($exifData['GPSAltitudeRef'] === 1 && (\is_int($gpsAltitude) || \is_float($gpsAltitude))) {
                $exifData['GPSAltitude'] = -$gpsAltitude;
            }
            unset($exifData['GPSAltitudeRef']);
        }

        foreach (static::$gpsProperties as $gpsProperty) {
            $dmsCoordinates = self::toFloatList($exifData[$gpsProperty] ?? null);
            $cardinalDirectionReference = $exifData[$gpsProperty . 'Ref'] ?? null;
            if ($dmsCoordinates !== null) {
                $exifData[$gpsProperty] = CoordinatesConverter::convertDmsToDd(
                    $dmsCoordinates,
                    \is_string($cardinalDirectionReference) ? $cardinalDirectionReference : ''
                );
            }
            unset($exifData[$gpsProperty . 'Ref']);
        }

        $gpsDateStamp = $exifData['GPSDateStamp'] ?? null;
        $gpsTimeStamp = self::toFloatList($exifData['GPSTimeStamp'] ?? null);
        if (\is_string($gpsDateStamp) && $gpsTimeStamp !== null && \count($gpsTimeStamp) >= 3) {
            $exifData['GPSDateTimeStamp'] = DateConverter::convertGpsDateAndTime(
                $gpsDateStamp,
                $gpsTimeStamp
            );
            unset($exifData['GPSTimeStamp'], $exifData['GPSDateStamp']);
        }

        foreach ($exifData as $property => $value) {
            $exifData[$property] = Exif::interpretValue($property, $value);
        }

        foreach (static::$subSecondProperties as $subSecondProperty => $dateTimeProperty) {
            $dateTime = $exifData[$dateTimeProperty] ?? null;
            $subSecondValue = $exifData[$subSecondProperty] ?? null;
            if ($dateTime instanceof \DateTimeInterface
                && (\is_string($subSecondValue) || \is_int($subSecondValue))) {
                $exifData[$dateTimeProperty] = \DateTime::createFromFormat(
                    'Y-m-d H:i:s.u',
                    $dateTime->format('Y-m-d H:i:s.') . $subSecondValue
                );
                unset($exifData[$subSecondProperty]);
            }
        }

        foreach (static::$timeOffsetProperties as $timeOffsetProperty => $dateTimeProperty) {
            $dateTime = $exifData[$dateTimeProperty] ?? null;
            $timeOffsetValue = $exifData[$timeOffsetProperty] ?? null;
            if ($dateTime instanceof \DateTimeInterface && \is_string($timeOffsetValue)) {
                $exifData[$dateTimeProperty] = \DateTime::createFromFormat(
                    'Y-m-d H:i:s.uP',
                    $dateTime->format('Y-m-d H:i:s.u') . $timeOffsetValue
                );
                unset($exifData[$timeOffsetProperty]);
            }
        }

        // wrongly encoded UserComment breaks saving of the whole data set,
        // so check for correct encoding and remove if necessary
        if (isset($exifData['UserComment']) && \is_string($exifData['UserComment'])) {
            $userComment = $exifData['UserComment'];
            $characterCode = \substr($userComment, 0, 8);
            $value = \substr($userComment, 8);
            switch ($characterCode) {
                case \chr(0x41) . \chr(0x53) . \chr(0x43) . \chr(0x49) . \chr(0x49)
                    . \chr(0x0) . \chr(0x0) . \chr(0x0): // ASCII
                    $encoding = 'US-ASCII';
                    break;
                case \chr(0x4A) . \chr(0x49) . \chr(0x53) . \chr(0x0) . \chr(0x0)
                    . \chr(0x0) . \chr(0x0) . \chr(0x0): // JIS
                    $encoding = 'EUC-JP';
                    break;
                case \chr(0x55) . \chr(0x4E) . \chr(0x49) . \chr(0x43) . \chr(0x4F)
                    . \chr(0x44) . \chr(0x45) . \chr(0x0): // Unicode
                    $encoding = 'UTF-8';
                    break;
                case \chr(0x0) . \chr(0x0) . \chr(0x0) . \chr(0x0) . \chr(0x0)
                    . \chr(0x0) . \chr(0x0) . \chr(0x0): // Undefined
                default:
                    // try it with ASCII anyway
                    $encoding = 'ASCII';
                    $value = $userComment;
            }
            if (\mb_check_encoding($value, $encoding)) {
                $exifData['UserComment'] = $value;
            } else {
                unset($exifData['UserComment']);
            }
        }

        $metaData = new ExtractedMetaData();
        foreach ($exifData as $property => $value) {
            if ($value === null || $value === '' || $value === []) {
                continue;
            }
            $metaData->set('exif.' . $property, self::convertValueForMetadata($value));
        }

        return $metaData;
    }

    /**
     * EXIF values are untyped, but the converters only work on scalars.
     *
     * @phpstan-assert-if-true float|int|string $value
     */
    private static function isRationalValue(mixed $value): bool
    {
        return \is_string($value) || \is_int($value) || \is_float($value);
    }

    /**
     * EXIF rational arrays are untyped; the coordinate converter needs a list of numbers.
     *
     * @return list<float>|null
     */
    private static function toFloatList(mixed $value): ?array
    {
        if (!\is_array($value)) {
            return null;
        }
        $floatValues = [];
        foreach ($value as $singleValue) {
            if (!\is_int($singleValue) && !\is_float($singleValue)) {
                return null;
            }
            $floatValues[] = (float)$singleValue;
        }
        return $floatValues;
    }
}
