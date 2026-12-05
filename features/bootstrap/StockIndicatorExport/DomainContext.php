<?php

declare(strict_types=1);

namespace Acme\Test\StockIndicatorExport;

use Acme\StockIndicatorExport\Domain\Exception\ProductNotFoundException;
use Acme\StockIndicatorExport\Domain\Model\Product\Product;
use Acme\StockIndicatorExport\Domain\Model\Product\ProductSku;
use Acme\StockIndicatorExport\Domain\Model\Product\ProductSkuList;
use Acme\StockIndicatorExport\Domain\Model\StockIndicatorExportDocument\StockIndicatorExportDocument;
use Acme\StockIndicatorExport\Domain\Model\StockIndicatorExportDocument\StockIndicatorExportDocumentEntry;
use Acme\StockIndicatorExport\Domain\Model\StockIndicatorExportDocument\StockIndicatorExportDocumentId;

/**
 * The domain level: the export done with the domain's objects only, without Magento or the application layer
 *
 * The fastest level, for the business rules (which stock indicator a stock level gets).
 */
final class DomainContext extends StockIndicatorExportContext
{
    /** @var array<string, Product> */
    private array $products = [];

    protected function addToCatalog(Product $product): void
    {
        $this->products[$product->sku()->toString()] = $product;
    }

    protected function removeFromCatalog(ProductSku $sku): void
    {
        unset($this->products[$sku->toString()]);
    }

    protected function emptyCatalog(): void
    {
        $this->products = [];
    }

    protected function exportProduct(ProductSku $sku): StockIndicatorExportDocument
    {
        return $this->documentOf([$this->product($sku)]);
    }

    protected function exportProducts(ProductSkuList $skus): StockIndicatorExportDocument
    {
        $products = [];
        foreach ($skus as $sku) {
            $products[] = $this->product($sku);
        }

        return $this->documentOf($products);
    }

    protected function exportCatalog(): StockIndicatorExportDocument
    {
        return $this->documentOf(array_values($this->products));
    }

    private function product(ProductSku $sku): Product
    {
        return $this->products[$sku->toString()] ?? throw ProductNotFoundException::fromSku($sku);
    }

    /**
     * @param list<Product> $products
     */
    private function documentOf(array $products): StockIndicatorExportDocument
    {
        return StockIndicatorExportDocument::fromDocumentIdAndEntries(
            StockIndicatorExportDocumentId::fromString('test'),
            array_map(StockIndicatorExportDocumentEntry::fromProduct(...), $products)
        );
    }
}
