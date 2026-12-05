<?php

declare(strict_types=1);

namespace Acme\StockIndicatorExport\Domain\Model\Product;

use ArrayIterator;
use IteratorAggregate;
use Traversable;

/**
 * @implements IteratorAggregate<int, Product>
 */
final class ProductList implements IteratorAggregate
{
    /**
     * @param list<Product> $products
     */
    private function __construct(
        private readonly array $products,
    ) {
    }

    /**
     * @param list<Product> $products
     */
    public static function fromProducts(array $products): self
    {
        return new self($products);
    }

    public function has(ProductSku $sku): bool
    {
        foreach ($this->products as $product) {
            if ($product->sku()->equals($sku)) {
                return true;
            }
        }

        return false;
    }

    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->products);
    }
}
