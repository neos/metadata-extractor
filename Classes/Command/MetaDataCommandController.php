<?php

declare(strict_types=1);
namespace Neos\MetaData\Extractor\Command;

/*
 * This file is part of the Neos.MetaData.Extractor package.
 */

use Neos\Flow\Annotations as Flow;
use Neos\Flow\Cli\CommandController;
use Neos\Flow\Persistence\Doctrine\PersistenceManager;
use Neos\Media\Domain\Model\Asset;
use Neos\Media\Domain\Repository\AssetRepository;
use Neos\MetaData\Extractor\Domain\ExtractionManager;

#[Flow\Scope('singleton')]
class MetaDataCommandController extends CommandController
{
    #[Flow\Inject]
    protected AssetRepository $assetRepository;

    #[Flow\Inject]
    protected ExtractionManager $extractionManager;

    #[Flow\Inject]
    protected PersistenceManager $persistenceManager;

    /**
     * Extracts MetaData from Assets
     */
    public function extractCommand(): void
    {
        $iterator = $this->assetRepository->findAllIterator();
        $assetCount = $this->assetRepository->countAll();

        if ($assetCount === 0) {
            $this->output->outputLine('No assets found.');
            return;
        }

        $this->output->progressStart($assetCount);
        $extractedCount = 0;
        foreach ($iterator as $item) {
            $asset = self::normalizeIteratorItem($item);
            if (!$asset instanceof Asset) {
                continue;
            }
            $this->extractionManager->extractMetaData($asset);

            $this->output->progressAdvance(1);

            if (++$extractedCount % 100 === 0) {
                $this->persistenceManager->persistAll();
            }
        }

        $this->persistenceManager->persistAll();
        $this->outputLine("\nFinished extraction.");
    }

    /**
     * Media 8 yields an array per row, Media 9 yields the asset itself.
     */
    private static function normalizeIteratorItem(mixed $item): mixed
    {
        return \is_array($item) ? \current($item) : $item;
    }
}
