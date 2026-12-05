<?php

declare(strict_types=1);

namespace Acme\Test\StockIndicatorExport;

use Acme\StockIndicatorExport\Domain\Model\Product\Product;
use Acme\StockIndicatorExport\Domain\Model\Product\ProductSku;
use Magento\Catalog\Api\Data\ProductInterfaceFactory;
use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Catalog\Model\Product\Type;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\InventoryApi\Api\Data\SourceItemInterface;
use Magento\InventoryApi\Api\Data\SourceItemInterfaceFactory;
use Magento\InventoryApi\Api\SourceItemsSaveInterface;

/**
 * Puts products into Magento's catalog, with their quantity in Magento's inventory (the default source)
 *
 * For the suites that use the real catalog: emptying it deletes every product, so run them on a test database only.
 */
final class MagentoCatalog
{
    private const DEFAULT_ATTRIBUTE_SET = 4;

    private const DEFAULT_SOURCE = 'default';

    public function __construct(
        private readonly ProductRepositoryInterface $productRepository,
        private readonly ProductInterfaceFactory $productFactory,
        private readonly SourceItemInterfaceFactory $sourceItemFactory,
        private readonly SourceItemsSaveInterface $sourceItemsSave,
        private readonly ResourceConnection $resourceConnection,
    ) {
    }

    public function add(Product $product): void
    {
        $sku = $product->sku()->toString();

        $magentoProduct = $this->productFactory->create()
            ->setSku($sku)
            ->setName('Test product ' . $sku)
            ->setTypeId(Type::TYPE_SIMPLE)
            ->setAttributeSetId(self::DEFAULT_ATTRIBUTE_SET)
            ->setPrice(10);
        $this->productRepository->save($magentoProduct);

        $quantity = $product->stock()->toInt();
        // the inventory's setters return nothing, so they can't be chained
        $sourceItem = $this->sourceItemFactory->create();
        $sourceItem->setSourceCode(self::DEFAULT_SOURCE);
        $sourceItem->setSku($sku);
        $sourceItem->setQuantity($quantity);
        $sourceItem->setStatus($quantity > 0 ? SourceItemInterface::STATUS_IN_STOCK : SourceItemInterface::STATUS_OUT_OF_STOCK);
        $this->sourceItemsSave->execute([$sourceItem]);
    }

    public function remove(ProductSku $sku): void
    {
        try {
            $this->productRepository->deleteById($sku->toString());
        } catch (NoSuchEntityException) {
            // not in the catalog
        }

        // deleting a product leaves its source items in the inventory
        $connection = $this->resourceConnection->getConnection();
        $connection->delete($connection->getTableName('inventory_source_item'), ['sku = ?' => $sku->toString()]);
    }

    public function clear(): void
    {
        $connection = $this->resourceConnection->getConnection();
        $connection->delete($connection->getTableName('catalog_product_entity'));
        $connection->delete($connection->getTableName('url_rewrite'), ['entity_type = ?' => 'product']);
        $connection->delete($connection->getTableName('inventory_source_item'));
    }
}
