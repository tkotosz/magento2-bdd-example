<?php

declare(strict_types=1);

namespace Acme\StockIndicatorExport\Domain\Model\StockIndicatorExportDocument;

use Acme\StockIndicatorExport\Domain\Model\Product\ProductStock;

/**
 * The state of a product's stock: red when it's out of stock, yellow when it's low (10 or less), green otherwise
 */
enum StockIndicator: string
{
    case Red = 'RED';
    case Yellow = 'YELLOW';
    case Green = 'GREEN';

    private const LOW_STOCK_THRESHOLD = 10;

    public static function fromProductStock(ProductStock $stock): self
    {
        return match (true) {
            $stock->toInt() === 0 => self::Red,
            $stock->toInt() <= self::LOW_STOCK_THRESHOLD => self::Yellow,
            default => self::Green,
        };
    }
}
