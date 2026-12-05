<?php

declare(strict_types=1);

namespace Acme\StockIndicatorExport\Domain\Model\StockIndicatorExportDocument;

final class StockIndicatorExportDocumentId
{
    private function __construct(
        private readonly string $id,
    ) {
    }

    public static function fromString(string $id): self
    {
        return new self($id);
    }

    public function toString(): string
    {
        return $this->id;
    }
}
