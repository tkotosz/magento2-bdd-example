<?php

declare(strict_types=1);

namespace Acme\Test\StockIndicatorExport;

use Acme\StockIndicatorExport\Domain\Exception\ProductNotFoundException;
use Acme\StockIndicatorExport\Domain\Model\Product\Product;
use Acme\StockIndicatorExport\Domain\Model\Product\ProductSku;
use Acme\StockIndicatorExport\Domain\Model\Product\ProductSkuList;
use Acme\StockIndicatorExport\Domain\Model\Product\ProductStock;
use Acme\StockIndicatorExport\Domain\Model\StockIndicatorExportDocument\StockIndicator;
use Acme\StockIndicatorExport\Domain\Model\StockIndicatorExportDocument\StockIndicatorExportDocument;
use Acme\StockIndicatorExport\Domain\Model\StockIndicatorExportDocument\StockIndicatorExportDocumentEntry;
use Acme\StockIndicatorExport\Domain\Model\StockIndicatorExportDocument\StockIndicatorExportDocumentId;
use Behat\Behat\Context\Context;
use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;
use Webmozart\Assert\Assert;

/**
 * The domain level: the export done with the domain's objects only, without Magento or the application layer
 *
 * The fastest level, for the business rules (which stock indicator a stock level gets).
 */
final class DomainContext implements Context
{
    /** @var array<string, Product> the catalog, by sku */
    private array $catalog = [];

    private ?Product $product = null;

    private ?StockIndicatorExportDocument $document = null;

    private ?string $exportError = null;

    private ?StockIndicator $inspectedStockIndicator = null;

    private int $checkedEntries = 0;

    #[Given('the catalog contains a product with sku :sku')]
    public function theCatalogContainsAProductWithSku(ProductSku $sku): void
    {
        $this->addToCatalog(Product::fromSku($sku));
    }

    #[Given('the catalog contains a product that has a stock level of :stock')]
    public function theCatalogContainsAProductThatHasAStockLevelOf(ProductStock $stock): void
    {
        $this->addToCatalog(Product::fromSkuAndStock(ProductSku::fromString('ACME-001'), $stock));
    }

    #[Given('the catalog contains these products:')]
    public function theCatalogContainsTheseProducts(ProductSkuList $skus): void
    {
        foreach ($skus as $sku) {
            $this->addToCatalog(Product::fromSku($sku));
        }
    }

    #[Given('the catalog contains only these products:')]
    public function theCatalogContainsOnlyTheseProducts(ProductSkuList $skus): void
    {
        $this->catalog = [];
        $this->theCatalogContainsTheseProducts($skus);
    }

    #[Given('the catalog does not contain a product with sku :sku')]
    public function theCatalogDoesNotContainAProductWithSku(ProductSku $sku): void
    {
        unset($this->catalog[$sku->toString()]);
    }

    #[Given('the stock indicator export document has been generated for this product')]
    #[When('the user runs the stock indicator export for this product')]
    public function theUserRunsTheStockIndicatorExportForThisProduct(): void
    {
        Assert::notNull($this->product, 'No product in the catalog yet');
        $this->theUserRunsTheStockIndicatorExportFor($this->product->sku());
    }

    #[When('the user runs the stock indicator export for :sku')]
    public function theUserRunsTheStockIndicatorExportFor(ProductSku $sku): void
    {
        $this->theUserRunsTheStockIndicatorExportForTheseProducts(ProductSkuList::fromSkus([$sku]));
    }

    #[When('the user runs the stock indicator export for these products:')]
    public function theUserRunsTheStockIndicatorExportForTheseProducts(ProductSkuList $skus): void
    {
        $entries = [];
        foreach ($skus as $sku) {
            $product = $this->catalog[$sku->toString()] ?? null;
            if ($product === null) {
                $this->exportError = ProductNotFoundException::fromSku($sku)->getMessage();

                return;
            }

            $entries[] = StockIndicatorExportDocumentEntry::fromProduct($product);
        }

        $this->document = StockIndicatorExportDocument::fromDocumentIdAndEntries(
            StockIndicatorExportDocumentId::fromString('test'),
            $entries
        );
    }

    #[When('the user runs the stock indicator export for the complete catalog')]
    public function theUserRunsTheStockIndicatorExportForTheCompleteCatalog(): void
    {
        $this->document = StockIndicatorExportDocument::fromDocumentIdAndEntries(
            StockIndicatorExportDocumentId::fromString('test'),
            array_values(array_map(StockIndicatorExportDocumentEntry::fromProduct(...), $this->catalog))
        );
    }

    #[When('the user checks the stock indicator for this product in the document')]
    public function theUserChecksTheStockIndicatorForThisProductInTheDocument(): void
    {
        Assert::notNull($this->product, 'No product in the catalog yet');
        Assert::notNull($this->document, 'No document was generated');
        $this->inspectedStockIndicator = $this->document->entryFor($this->product->sku())?->stockIndicator();
    }

    #[Then('a stock indicator export document is generated')]
    public function aStockIndicatorExportDocumentIsGenerated(): void
    {
        Assert::null($this->exportError, 'The export failed: %s');
        Assert::notNull($this->document, 'No document was generated');
    }

    #[Then('a stock indicator export document is not generated')]
    public function aStockIndicatorExportDocumentIsNotGenerated(): void
    {
        Assert::null($this->document, 'A document was generated');
    }

    #[Then('a product not found error for :sku is shown')]
    public function aProductNotFoundErrorForIsShown(ProductSku $sku): void
    {
        Assert::same($this->exportError, ProductNotFoundException::fromSku($sku)->getMessage());
    }

    #[Then('the document contains an entry for :sku')]
    public function theDocumentContainsAnEntryFor(ProductSku $sku): void
    {
        Assert::notNull($this->document, 'No document was generated');
        Assert::notNull($this->document->entryFor($sku), sprintf('No entry for %s', $sku->toString()));
        $this->checkedEntries++;
    }

    #[Then('the document contains exactly one entry for each product in the catalog')]
    public function theDocumentContainsExactlyOneEntryForEachProductInTheCatalog(): void
    {
        foreach ($this->catalog as $product) {
            $this->theDocumentContainsAnEntryFor($product->sku());
        }
    }

    #[Then('the document does not have any further entries')]
    public function theDocumentDoesNotHaveAnyFurtherEntries(): void
    {
        Assert::notNull($this->document, 'No document was generated');
        Assert::count($this->document, $this->checkedEntries, 'The document has %2$d entries, not %d');
    }

    #[Then('the user sees a :indicator stock indicator')]
    public function theUserSeesAStockIndicator(StockIndicator $indicator): void
    {
        Assert::same($this->inspectedStockIndicator, $indicator);
    }

    private function addToCatalog(Product $product): void
    {
        $this->catalog[$product->sku()->toString()] = $product;
        $this->product = $product;
    }
}
