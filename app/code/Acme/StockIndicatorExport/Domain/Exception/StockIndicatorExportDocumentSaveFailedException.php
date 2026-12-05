<?php

declare(strict_types=1);

namespace Acme\StockIndicatorExport\Domain\Exception;

use Acme\StockIndicatorExport\Domain\Model\StockIndicatorExportDocument\StockIndicatorExportDocumentId;
use RuntimeException;
use Throwable;

final class StockIndicatorExportDocumentSaveFailedException extends RuntimeException
{
    public static function fromDocumentIdAndPreviousError(
        StockIndicatorExportDocumentId $documentId,
        Throwable $previous,
    ): self {
        return new self(
            sprintf(
                'The stock indicator export document "%s" could not be saved: %s',
                $documentId->toString(),
                $previous->getMessage()
            ),
            0,
            $previous
        );
    }
}
