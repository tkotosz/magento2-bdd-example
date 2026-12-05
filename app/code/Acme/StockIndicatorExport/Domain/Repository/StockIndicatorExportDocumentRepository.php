<?php

declare(strict_types=1);

namespace Acme\StockIndicatorExport\Domain\Repository;

use Acme\StockIndicatorExport\Domain\Exception\StockIndicatorExportDocumentSaveFailedException;
use Acme\StockIndicatorExport\Domain\Model\StockIndicatorExportDocument\StockIndicatorExportDocument;

interface StockIndicatorExportDocumentRepository
{
    /**
     * @throws StockIndicatorExportDocumentSaveFailedException
     */
    public function save(StockIndicatorExportDocument $document): void;
}
