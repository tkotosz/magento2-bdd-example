<?php

declare(strict_types=1);

namespace Acme\StockIndicatorExport\Domain\Model\Product;

use InvalidArgumentException;

/**
 * Unique identifier of a product: a non-empty string without spaces
 */
final class ProductSku
{
    private function __construct(
        private readonly string $value,
    ) {
    }

    public static function fromString(string $value): self
    {
        if ($value === '') {
            throw new InvalidArgumentException('Product sku cannot be empty');
        }

        if (str_contains($value, ' ')) {
            throw new InvalidArgumentException('Product sku cannot contain spaces');
        }

        return new self($value);
    }

    public function toString(): string
    {
        return $this->value;
    }

    public function equals(self $sku): bool
    {
        return $this->value === $sku->value;
    }
}
