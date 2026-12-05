<?php

declare(strict_types=1);

namespace Acme\StockIndicatorExport\Domain\Model\StockIndicatorExportDocument;

use Acme\StockIndicatorExport\Domain\Model\Product\ProductSku;
use ArrayIterator;
use Countable;
use IteratorAggregate;
use Traversable;

/**
 * @implements IteratorAggregate<int, StockIndicatorExportDocumentEntry>
 */
final class StockIndicatorExportDocument implements IteratorAggregate, Countable
{
    /**
     * @param list<StockIndicatorExportDocumentEntry> $entries
     */
    private function __construct(
        private readonly StockIndicatorExportDocumentId $id,
        private array $entries,
    ) {
    }

    public static function fromDocumentId(StockIndicatorExportDocumentId $id): self
    {
        return new self($id, []);
    }

    /**
     * @param list<StockIndicatorExportDocumentEntry> $entries
     */
    public static function fromDocumentIdAndEntries(StockIndicatorExportDocumentId $id, array $entries): self
    {
        return new self($id, $entries);
    }

    public function documentId(): StockIndicatorExportDocumentId
    {
        return $this->id;
    }

    public function addEntry(StockIndicatorExportDocumentEntry $entry): void
    {
        $this->entries[] = $entry;
    }

    public function entryFor(ProductSku $sku): ?StockIndicatorExportDocumentEntry
    {
        foreach ($this->entries as $entry) {
            if ($entry->sku()->equals($sku)) {
                return $entry;
            }
        }

        return null;
    }

    public function count(): int
    {
        return count($this->entries);
    }

    public function getIterator(): Traversable
    {
        return new ArrayIterator($this->entries);
    }
}
