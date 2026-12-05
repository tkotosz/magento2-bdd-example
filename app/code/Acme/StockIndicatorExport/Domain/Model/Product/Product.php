<?php

declare(strict_types=1);

namespace Acme\StockIndicatorExport\Domain\Model\Product;

final class Product
{
    private function __construct(
        private readonly ProductSku $sku,
        private readonly ProductStock $stock,
    ) {
    }

    public static function fromSku(ProductSku $sku): self
    {
        return new self($sku, ProductStock::outOfStock());
    }

    public static function fromSkuAndStock(ProductSku $sku, ProductStock $stock): self
    {
        return new self($sku, $stock);
    }

    public function sku(): ProductSku
    {
        return $this->sku;
    }

    public function stock(): ProductStock
    {
        return $this->stock;
    }
}
