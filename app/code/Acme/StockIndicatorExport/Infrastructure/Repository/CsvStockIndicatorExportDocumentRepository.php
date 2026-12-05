<?php

declare(strict_types=1);

namespace Acme\StockIndicatorExport\Infrastructure\Repository;

use Acme\StockIndicatorExport\Domain\Exception\StockIndicatorExportDocumentSaveFailedException;
use Acme\StockIndicatorExport\Domain\Model\StockIndicatorExportDocument\StockIndicatorExportDocument;
use Acme\StockIndicatorExport\Domain\Repository\StockIndicatorExportDocumentRepository;
use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Framework\Exception\FileSystemException;
use Magento\Framework\File\Csv;
use Magento\Framework\Filesystem;

/**
 * Saves each document as a CSV file (sku, stock indicator per line) in var/export/stock_indicator_export
 */
final class CsvStockIndicatorExportDocumentRepository implements StockIndicatorExportDocumentRepository
{
    public const EXPORT_DIRECTORY = 'export/stock_indicator_export';

    public function __construct(
        private readonly Filesystem $filesystem,
        private readonly Csv $csv,
    ) {
    }

    public static function fileName(string $documentId): string
    {
        return sprintf('%s/stock_indicators_%s.csv', self::EXPORT_DIRECTORY, $documentId);
    }

    public function save(StockIndicatorExportDocument $document): void
    {
        $rows = [];
        foreach ($document as $entry) {
            $rows[] = [$entry->sku()->toString(), $entry->stockIndicator()->value];
        }

        try {
            $varDirectory = $this->filesystem->getDirectoryWrite(DirectoryList::VAR_DIR);
            $varDirectory->create(self::EXPORT_DIRECTORY);
            // replaces the file of an earlier export with the same document id
            $this->csv->appendData(
                $varDirectory->getAbsolutePath(self::fileName($document->documentId()->toString())),
                $rows
            );
        } catch (FileSystemException $exception) {
            throw StockIndicatorExportDocumentSaveFailedException::fromDocumentIdAndPreviousError(
                $document->documentId(),
                $exception
            );
        }
    }
}
