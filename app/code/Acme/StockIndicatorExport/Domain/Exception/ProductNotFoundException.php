<?php

declare(strict_types=1);

namespace Acme\StockIndicatorExport\Domain\Exception;

use Acme\StockIndicatorExport\Domain\Model\Product\ProductSku;
use RuntimeException;

final class ProductNotFoundException extends RuntimeException
{
    public static function fromSku(ProductSku $sku): self
    {
        return new self(sprintf('Product "%s" does not exist', $sku->toString()));
    }
}
