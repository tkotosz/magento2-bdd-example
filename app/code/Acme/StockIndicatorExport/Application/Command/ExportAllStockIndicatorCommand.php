<?php

declare(strict_types=1);

namespace Acme\StockIndicatorExport\Application\Command;

use Acme\StockIndicatorExport\Domain\Model\StockIndicatorExportDocument\StockIndicatorExportDocumentId;

/**
 * Export the stock indicators of the whole catalog
 */
final class ExportAllStockIndicatorCommand
{
    public function __construct(
        private readonly string $documentId,
    ) {
    }

    public function documentId(): StockIndicatorExportDocumentId
    {
        return StockIndicatorExportDocumentId::fromString($this->documentId);
    }
}
