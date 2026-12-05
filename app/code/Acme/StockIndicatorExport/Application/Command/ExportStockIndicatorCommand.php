<?php

declare(strict_types=1);

namespace Acme\StockIndicatorExport\Application\Command;

use Acme\StockIndicatorExport\Domain\Model\Product\ProductSku;
use Acme\StockIndicatorExport\Domain\Model\StockIndicatorExportDocument\StockIndicatorExportDocumentId;

/**
 * Export the stock indicator of one product
 */
final class ExportStockIndicatorCommand
{
    public function __construct(
        private readonly string $documentId,
        private readonly string $productSku,
    ) {
    }

    public function documentId(): StockIndicatorExportDocumentId
    {
        return StockIndicatorExportDocumentId::fromString($this->documentId);
    }

    public function productSku(): ProductSku
    {
        return ProductSku::fromString($this->productSku);
    }
}
