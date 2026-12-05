<?php

declare(strict_types=1);

namespace Acme\Test\StockIndicatorExport;

use Acme\StockIndicatorExport\Domain\Model\Product\ProductSku;
use Acme\StockIndicatorExport\Domain\Model\StockIndicatorExportDocument\StockIndicator;
use Acme\StockIndicatorExport\Domain\Model\StockIndicatorExportDocument\StockIndicatorExportDocument;
use Acme\StockIndicatorExport\Domain\Model\StockIndicatorExportDocument\StockIndicatorExportDocumentEntry;
use Acme\StockIndicatorExport\Domain\Model\StockIndicatorExportDocument\StockIndicatorExportDocumentId;
use RuntimeException;
use SplFileObject;

/**
 * Reads a document back from the CSV file the export wrote
 */
final class CsvDocumentFile
{
    public static function read(string $file, StockIndicatorExportDocumentId $documentId): StockIndicatorExportDocument
    {
        if (!is_file($file)) {
            throw new RuntimeException(sprintf('The export did not write %s', $file));
        }

        $document = StockIndicatorExportDocument::fromDocumentId($documentId);
        $csv = new SplFileObject($file);
        $csv->setFlags(SplFileObject::READ_CSV | SplFileObject::SKIP_EMPTY | SplFileObject::READ_AHEAD);

        foreach ($csv as $row) {
            if (!is_array($row) || count($row) !== 2 || !is_string($row[0]) || !is_string($row[1])) {
                continue;
            }

            $document->addEntry(StockIndicatorExportDocumentEntry::fromSkuAndStockIndicator(
                ProductSku::fromString($row[0]),
                StockIndicator::from($row[1])
            ));
        }

        return $document;
    }
}
