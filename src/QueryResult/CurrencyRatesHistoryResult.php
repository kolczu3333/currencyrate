<?php

declare(strict_types=1);

namespace TechMate\Module\CurrencyRate\QueryResult;

final class CurrencyRatesHistoryResult
{
    /**
     * @param list<CurrencyRateDto> $rates
     */
    public function __construct(
        public readonly array $rates,
        public readonly int $totalCount,
        public readonly int $page,
        public readonly int $perPage,
        public readonly string $sortBy,
        public readonly string $sortOrder,
    ) {
    }
}
