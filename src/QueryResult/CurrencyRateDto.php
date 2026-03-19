<?php

declare(strict_types=1);

namespace TechMate\Module\CurrencyRate\QueryResult;

final class CurrencyRateDto
{
    public function __construct(
        public readonly string $currencyCode,
        public readonly string $date,
        public readonly float $rate,
    ) {
    }
}
