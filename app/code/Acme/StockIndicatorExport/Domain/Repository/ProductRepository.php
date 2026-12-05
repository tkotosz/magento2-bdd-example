<?php

declare(strict_types=1);

namespace Acme\StockIndicatorExport\Domain\Repository;

use Acme\StockIndicatorExport\Domain\Exception\ProductNotFoundException;
use Acme\StockIndicatorExport\Domain\Model\Product\Product;
use Acme\StockIndicatorExport\Domain\Model\Product\ProductList;
use Acme\StockIndicatorExport\Domain\Model\Product\ProductSku;
use Acme\StockIndicatorExport\Domain\Model\Product\ProductSkuList;

/**
 * The catalog
 */
interface ProductRepository
{
    /**
     * @throws ProductNotFoundException
     */
    public function findBySku(ProductSku $sku): Product;

    /**
     * The products of the list that are in the catalog
     */
    public function findBySkuList(ProductSkuList $skus): ProductList;

    public function findAll(): ProductList;
}
