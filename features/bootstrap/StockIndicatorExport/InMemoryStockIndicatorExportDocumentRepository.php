<?php

declare(strict_types=1);

namespace Acme\Test\StockIndicatorExport;

use Acme\StockIndicatorExport\Domain\Model\StockIndicatorExportDocument\StockIndicatorExportDocument;
use Acme\StockIndicatorExport\Domain\Model\StockIndicatorExportDocument\StockIndicatorExportDocumentId;
use Acme\StockIndicatorExport\Domain\Repository\StockIndicatorExportDocumentRepository;

/**
 * Keeps the documents in memory instead of writing CSV files: replaces the CSV repository in the application suite
 */
final class InMemoryStockIndicatorExportDocumentRepository implements StockIndicatorExportDocumentRepository
{
    /** @var array<string, StockIndicatorExportDocument> */
    private array $documents = [];

    public function save(StockIndicatorExportDocument $document): void
    {
        $this->documents[$document->documentId()->toString()] = $document;
    }

    public function find(StockIndicatorExportDocumentId $id): ?StockIndicatorExportDocument
    {
        return $this->documents[$id->toString()] ?? null;
    }
}
