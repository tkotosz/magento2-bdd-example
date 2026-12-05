<?php

declare(strict_types=1);

namespace Acme\StockIndicatorExport\Application\Command;

use Acme\StockIndicatorExport\Domain\Model\Product\ProductSkuList;
use Acme\StockIndicatorExport\Domain\Model\StockIndicatorExportDocument\StockIndicatorExportDocumentId;

/**
 * Export the stock indicators of a list of products
 */
final class ExportStockIndicatorListCommand
{
    /**
     * @param list<string> $productSkus
     */
    public function __construct(
        private readonly string $documentId,
        private readonly array $productSkus,
    ) {
    }

    public function documentId(): StockIndicatorExportDocumentId
    {
        return StockIndicatorExportDocumentId::fromString($this->documentId);
    }

    public function productSkuList(): ProductSkuList
    {
        return ProductSkuList::fromStrings($this->productSkus);
    }
}
