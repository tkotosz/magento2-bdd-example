<?php

declare(strict_types=1);

namespace Acme\StockIndicatorExport\Domain\Model\StockIndicatorExportDocument;

use Acme\StockIndicatorExport\Domain\Model\Product\Product;
use Acme\StockIndicatorExport\Domain\Model\Product\ProductSku;

/**
 * A product's sku and its stock indicator
 */
final class StockIndicatorExportDocumentEntry
{
    private function __construct(
        private readonly ProductSku $sku,
        private readonly StockIndicator $stockIndicator,
    ) {
    }

    public static function fromSkuAndStockIndicator(ProductSku $sku, StockIndicator $stockIndicator): self
    {
        return new self($sku, $stockIndicator);
    }

    public static function fromProduct(Product $product): self
    {
        return new self($product->sku(), StockIndicator::fromProductStock($product->stock()));
    }

    public function sku(): ProductSku
    {
        return $this->sku;
    }

    public function stockIndicator(): StockIndicator
    {
        return $this->stockIndicator;
    }
}
