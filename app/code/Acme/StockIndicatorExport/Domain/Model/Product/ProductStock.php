<?php

declare(strict_types=1);

namespace Acme\StockIndicatorExport\Domain\Model\Product;

use InvalidArgumentException;

/**
 * How many of a product are available: zero or more
 */
final class ProductStock
{
    private function __construct(
        private readonly int $value,
    ) {
    }

    public static function fromInt(int $value): self
    {
        if ($value < 0) {
            throw new InvalidArgumentException('Stock level cannot be less than 0');
        }

        return new self($value);
    }

    public static function outOfStock(): self
    {
        return new self(0);
    }

    public function toInt(): int
    {
        return $this->value;
    }
}
