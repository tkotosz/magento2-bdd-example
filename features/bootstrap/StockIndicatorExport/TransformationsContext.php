<?php

declare(strict_types=1);

namespace Acme\Test\StockIndicatorExport;

use Acme\StockIndicatorExport\Domain\Model\Product\ProductSku;
use Acme\StockIndicatorExport\Domain\Model\Product\ProductSkuList;
use Acme\StockIndicatorExport\Domain\Model\Product\ProductStock;
use Acme\StockIndicatorExport\Domain\Model\StockIndicatorExportDocument\StockIndicator;
use Behat\Behat\Context\Context;
use Behat\Gherkin\Node\TableNode;
use Behat\Transformation\Transform;

/**
 * Turns the values in the steps into the domain's types, for every suite
 */
final class TransformationsContext implements Context
{
    #[Transform]
    public function productSku(string $sku): ProductSku
    {
        return ProductSku::fromString($sku);
    }

    #[Transform]
    public function productStock(string $stock): ProductStock
    {
        return ProductStock::fromInt((int) $stock);
    }

    #[Transform]
    public function stockIndicator(string $indicator): StockIndicator
    {
        return StockIndicator::from(strtoupper($indicator));
    }

    #[Transform]
    public function productSkuList(TableNode $table): ProductSkuList
    {
        return ProductSkuList::fromStrings(array_column($table->getColumnsHash(), 'sku'));
    }
}
