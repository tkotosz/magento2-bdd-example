<?php

declare(strict_types=1);

namespace Acme\StockIndicatorExport\Domain\Model\Product;

use ArrayIterator;
use IteratorAggregate;
use Traversable;

/**
 * @implements IteratorAggregate<int, ProductSku>
 */
final class ProductSkuList implements IteratorAggregate
{
    /**
     * @param list<ProductSku> $skus
     */
    private function __construct(
        private readonly array $skus,
    ) {
    }

    /**
     * @param list<ProductSku> $skus
     */
    public static function fromSkus(array $skus): self
    {
        return new self($skus);
    }

    /**
     * @param list<string> $skus
     */
    public static function fromStrings(array $skus): self
    {
        return new self(array_map(ProductSku::fromString(...), $skus));
    }

    public function has(ProductSku $sku): bool
    {
        foreach ($this->skus as $listedSku) {
            if ($listedSku->equals($sku)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return list<string>
     */
    public function toStrings(): array
    {
        return array_map(static fn (ProductSku $sku): string => $sku->toString(), $this->skus);
    }

    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->skus);
    }
}
