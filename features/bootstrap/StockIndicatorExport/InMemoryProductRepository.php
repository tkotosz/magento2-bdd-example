<?php

declare(strict_types=1);

namespace Acme\Test\StockIndicatorExport;

use Acme\StockIndicatorExport\Domain\Exception\ProductNotFoundException;
use Acme\StockIndicatorExport\Domain\Model\Product\Product;
use Acme\StockIndicatorExport\Domain\Model\Product\ProductList;
use Acme\StockIndicatorExport\Domain\Model\Product\ProductSku;
use Acme\StockIndicatorExport\Domain\Model\Product\ProductSkuList;
use Acme\StockIndicatorExport\Domain\Repository\ProductRepository;

/**
 * A catalog in memory: replaces Magento's in the application suite (see features/bootstrap/di/in-memory.xml)
 */
final class InMemoryProductRepository implements ProductRepository
{
    /** @var array<string, Product> */
    private array $products = [];

    public function add(Product $product): void
    {
        $this->products[$product->sku()->toString()] = $product;
    }

    public function remove(ProductSku $sku): void
    {
        unset($this->products[$sku->toString()]);
    }

    public function clear(): void
    {
        $this->products = [];
    }

    public function findBySku(ProductSku $sku): Product
    {
        return $this->products[$sku->toString()] ?? throw ProductNotFoundException::fromSku($sku);
    }

    public function findBySkuList(ProductSkuList $skus): ProductList
    {
        return ProductList::fromProducts(array_values(array_filter(
            $this->products,
            static fn (Product $product): bool => $skus->has($product->sku())
        )));
    }

    public function findAll(): ProductList
    {
        return ProductList::fromProducts(array_values($this->products));
    }
}
