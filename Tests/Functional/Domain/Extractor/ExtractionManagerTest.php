<?php
namespace Neos\MetaData\Extractor\Tests\Functional\Domain\Extractor;

/*
 * This file is part of the Neos.MetaData.Extractor package.
 *
 * (c) Contributors of the Neos Project - www.neos.io
 *
 * This package is Open Source Software. For the full copyright and license
 * information, please view the LICENSE file which was distributed with this
 * source code.
 */

use Neos\Flow\SignalSlot\Dispatcher;
use Neos\Media\Domain\Service\AssetService;
use Neos\MetaData\Domain\Dto\MetaDataPropertyName;
use Neos\MetaData\Extractor\Domain\ExtractionManager;
use Neos\MetaData\Extractor\Tests\Functional\AbstractExtractorTestCase;

class ExtractionManagerTest extends AbstractExtractorTestCase
{
    /**
     * @var ExtractionManager
     */
    protected $extractionManager;

    /**
     * @inheritDoc
     */
    public function setUp(): void
    {
        parent::setUp();

        /** @var ExtractionManager $extractionManager */
        $extractionManager = $this->objectManager->get(ExtractionManager::class);
        $this->extractionManager = $extractionManager;
    }

    /**
     * @test
     */
    public function instanceCreated(): void
    {
        $this->assertInstanceOf(ExtractionManager::class, $this->extractionManager);
    }

    /**
     * Extraction reads the file of the asset, so it must react to created assets and replaced resources,
     * but not to `assetUpdated` - that is also emitted when only metadata or other asset fields change.
     *
     * @test
     */
    public function extractionIsConnectedToFileChangesOnly(): void
    {
        /** @var Dispatcher $dispatcher */
        $dispatcher = $this->objectManager->get(Dispatcher::class);

        self::assertContains(
            ExtractionManager::class,
            array_column($dispatcher->getSlots(AssetService::class, 'assetCreated'), 'class'),
        );
        self::assertContains(
            ExtractionManager::class,
            array_column($dispatcher->getSlots(AssetService::class, 'assetResourceReplaced'), 'class'),
        );
        self::assertNotContains(
            ExtractionManager::class,
            array_column($dispatcher->getSlots(AssetService::class, 'assetUpdated'), 'class'),
        );
    }

    /**
     * @test
     */
    public function extractMetaData(): void
    {
        $extractedData = $this->extractionManager->extractMetaData($this->testAsset);

        $this->assertSame('Canon EOS 5D Mark II', $extractedData->get('exif.Model'));
        $this->assertSame('Otara', $extractedData->get('iptc.City'));

        // the values of the defined properties are persisted and can be read back via the MetaDataManager
        $this->assertSame('Canon EOS 5D Mark II', $this->getStoredMetaDataPropertyValue('exif.Model'));
        $this->assertSame('Daniel Lienert', $this->getStoredMetaDataPropertyValue('exif.Artist'));
        $this->assertSame('© Daniel Lienert', $this->getStoredMetaDataPropertyValue('iptc.CopyrightNotice'));
        $this->assertSame(
            '["Beste","Leuchtturm","Neu Seeland","Neuseeland","New Zealand"]',
            $this->getStoredMetaDataPropertyValue('iptc.Keywords')
        );

        // only properties that are defined in the meta data configuration are persisted
        $this->assertTrue($extractedData->has('exif.MimeType'));
        $this->assertSame('image/jpeg', $extractedData->get('exif.MimeType'));
        $this->assertFalse(
            $this->metaDataManager->getPropertyDefinitions()->include(MetaDataPropertyName::fromString('exif.MimeType'))
        );
    }
}
