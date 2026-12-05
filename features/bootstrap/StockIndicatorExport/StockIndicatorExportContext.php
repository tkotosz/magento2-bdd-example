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
use Behat\Behat\Context\Context;
use Behat\Step\Given;
use Behat\Step\Then;
use Behat\Step\When;
use RuntimeException;

/**
 * The steps of the stock indicator export feature, the same for every level the feature is tested at
 *
 * Each level (suite) has a subclass that decides how the catalog is set up and how the export runs: with the domain's
 * objects only, through the application's command handlers, or through the console command.
 */
abstract class StockIndicatorExportContext implements Context
{
    /** @var array<string, Product> the products this scenario put in the catalog, by sku */
    private array $catalog = [];

    private ?Product $product = null;

    private ?StockIndicatorExportDocument $document = null;

    private ?string $exportError = null;

    private ?StockIndicator $inspectedStockIndicator = null;

    private int $checkedEntries = 0;

    abstract protected function addToCatalog(Product $product): void;

    abstract protected function removeFromCatalog(ProductSku $sku): void;

    abstract protected function emptyCatalog(): void;

    /**
     * Runs the export for one product and returns the document it made
     *
     * @throws RuntimeException when the export fails
     */
    abstract protected function exportProduct(ProductSku $sku): StockIndicatorExportDocument;

    /**
     * @throws RuntimeException when the export fails
     */
    abstract protected function exportProducts(ProductSkuList $skus): StockIndicatorExportDocument;

    /**
     * @throws RuntimeException when the export fails
     */
    abstract protected function exportCatalog(): StockIndicatorExportDocument;

    #[Given('the catalog contains a product with sku :sku')]
    public function theCatalogContainsAProductWithSku(ProductSku $sku): void
    {
        $this->add(Product::fromSku($sku));
    }

    #[Given('the catalog contains a product that has a stock level of :stock')]
    public function theCatalogContainsAProductThatHasAStockLevelOf(ProductStock $stock): void
    {
        $this->add(Product::fromSkuAndStock(ProductSku::fromString('ACME-001'), $stock));
    }

    #[Given('the catalog contains these products:')]
    public function theCatalogContainsTheseProducts(ProductSkuList $skus): void
    {
        foreach ($skus as $sku) {
            $this->add(Product::fromSku($sku));
        }
    }

    #[Given('the catalog contains only these products:')]
    public function theCatalogContainsOnlyTheseProducts(ProductSkuList $skus): void
    {
        $this->emptyCatalog();
        $this->catalog = [];
        $this->theCatalogContainsTheseProducts($skus);
    }

    #[Given('the catalog does not contain a product with sku :sku')]
    public function theCatalogDoesNotContainAProductWithSku(ProductSku $sku): void
    {
        $this->removeFromCatalog($sku);
        unset($this->catalog[$sku->toString()]);
    }

    #[Given('the stock indicator export document has been generated for this product')]
    #[When('the user runs the stock indicator export for this product')]
    public function theUserRunsTheStockIndicatorExportForThisProduct(): void
    {
        $this->theUserRunsTheStockIndicatorExportFor($this->product()->sku());
    }

    #[When('the user runs the stock indicator export for :sku')]
    public function theUserRunsTheStockIndicatorExportFor(ProductSku $sku): void
    {
        $this->runExport(fn (): StockIndicatorExportDocument => $this->exportProduct($sku));
    }

    #[When('the user runs the stock indicator export for these products:')]
    public function theUserRunsTheStockIndicatorExportForTheseProducts(ProductSkuList $skus): void
    {
        $this->runExport(fn (): StockIndicatorExportDocument => $this->exportProducts($skus));
    }

    #[When('the user runs the stock indicator export for the complete catalog')]
    public function theUserRunsTheStockIndicatorExportForTheCompleteCatalog(): void
    {
        $this->runExport($this->exportCatalog(...));
    }

    #[When('the user checks the stock indicator for this product in the document')]
    public function theUserChecksTheStockIndicatorForThisProductInTheDocument(): void
    {
        $this->inspectedStockIndicator = $this->document()->entryFor($this->product()->sku())?->stockIndicator();
    }

    #[Then('a stock indicator export document is generated')]
    public function aStockIndicatorExportDocumentIsGenerated(): void
    {
        $this->check($this->exportError === null, 'The export failed: ' . $this->exportError);
        $this->check($this->document !== null, 'No document was generated');
    }

    #[Then('a stock indicator export document is not generated')]
    public function aStockIndicatorExportDocumentIsNotGenerated(): void
    {
        $this->check($this->document === null, 'A document was generated');
    }

    #[Then('a product not found error for :sku is shown')]
    public function aProductNotFoundErrorForIsShown(ProductSku $sku): void
    {
        $expected = ProductNotFoundException::fromSku($sku)->getMessage();
        $this->check(
            $this->exportError !== null && str_contains($this->exportError, $expected),
            sprintf('Expected the error "%s", got: %s', $expected, $this->exportError ?? 'no error')
        );
    }

    #[Then('the document contains an entry for :sku')]
    public function theDocumentContainsAnEntryFor(ProductSku $sku): void
    {
        $this->check($this->document()->entryFor($sku) !== null, sprintf('No entry for %s', $sku->toString()));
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
        $this->check(
            count($this->document()) === $this->checkedEntries,
            sprintf('The document has %d entries, not %d', count($this->document()), $this->checkedEntries)
        );
    }

    #[Then('the user sees a :indicator stock indicator')]
    public function theUserSeesAStockIndicator(StockIndicator $indicator): void
    {
        $this->check(
            $this->inspectedStockIndicator === $indicator,
            sprintf('The stock indicator is %s, not %s', $this->inspectedStockIndicator->name ?? 'missing', $indicator->name)
        );
    }

    /**
     * The products this scenario put in the catalog
     *
     * @return array<string, Product>
     */
    protected function catalog(): array
    {
        return $this->catalog;
    }

    private function add(Product $product): void
    {
        $this->addToCatalog($product);
        $this->catalog[$product->sku()->toString()] = $product;
        $this->product = $product;
    }

    /**
     * @param callable(): StockIndicatorExportDocument $export
     */
    private function runExport(callable $export): void
    {
        try {
            $this->document = $export();
        } catch (RuntimeException $exception) {
            $this->exportError = $exception->getMessage();
        }
    }

    private function check(bool $condition, string $failure): void
    {
        if (!$condition) {
            throw new RuntimeException($failure);
        }
    }

    private function product(): Product
    {
        return $this->product ?? throw new RuntimeException('No product in the catalog yet');
    }

    private function document(): StockIndicatorExportDocument
    {
        return $this->document ?? throw new RuntimeException('No document was generated');
    }
}
