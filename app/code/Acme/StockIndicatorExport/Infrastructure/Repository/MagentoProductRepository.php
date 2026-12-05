<?php

declare(strict_types=1);

namespace Acme\StockIndicatorExport\Infrastructure\Repository;

use Acme\StockIndicatorExport\Domain\Exception\ProductNotFoundException;
use Acme\StockIndicatorExport\Domain\Model\Product\Product;
use Acme\StockIndicatorExport\Domain\Model\Product\ProductList;
use Acme\StockIndicatorExport\Domain\Model\Product\ProductSku;
use Acme\StockIndicatorExport\Domain\Model\Product\ProductSkuList;
use Acme\StockIndicatorExport\Domain\Model\Product\ProductStock;
use Acme\StockIndicatorExport\Domain\Repository\ProductRepository;
use Magento\Framework\Api\SearchCriteriaBuilder;
use Magento\InventoryApi\Api\Data\SourceItemInterface;
use Magento\InventoryApi\Api\SourceItemRepositoryInterface;

/**
 * The catalog, as Magento's inventory has it: the products with their quantity (source items)
 */
final class MagentoProductRepository implements ProductRepository
{
    public function __construct(
        private readonly SourceItemRepositoryInterface $sourceItemRepository,
        private readonly SearchCriteriaBuilder $searchCriteriaBuilder,
    ) {
    }

    public function findBySku(ProductSku $sku): Product
    {
        $searchCriteria = $this->searchCriteriaBuilder
            ->addFilter(SourceItemInterface::SKU, $sku->toString())
            ->create();

        $sourceItems = $this->sourceItemRepository->getList($searchCriteria)->getItems();
        $sourceItem = reset($sourceItems);

        if ($sourceItem === false) {
            throw ProductNotFoundException::fromSku($sku);
        }

        return $this->toProduct($sourceItem);
    }

    public function findBySkuList(ProductSkuList $skus): ProductList
    {
        $searchCriteria = $this->searchCriteriaBuilder
            ->addFilter(SourceItemInterface::SKU, $skus->toStrings(), 'in')
            ->create();

        return $this->toProductList($this->sourceItemRepository->getList($searchCriteria)->getItems());
    }

    public function findAll(): ProductList
    {
        return $this->toProductList(
            $this->sourceItemRepository->getList($this->searchCriteriaBuilder->create())->getItems()
        );
    }

    /**
     * @param SourceItemInterface[] $sourceItems
     */
    private function toProductList(array $sourceItems): ProductList
    {
        return ProductList::fromProducts(array_values(array_map($this->toProduct(...), $sourceItems)));
    }

    private function toProduct(SourceItemInterface $sourceItem): Product
    {
        return Product::fromSkuAndStock(
            ProductSku::fromString((string) $sourceItem->getSku()),
            ProductStock::fromInt((int) $sourceItem->getQuantity())
        );
    }
}
