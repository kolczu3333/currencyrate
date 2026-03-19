<?php

declare(strict_types=1);

namespace TechMate\Module\CurrencyRate\Query;

final class GetCurrencyRatesHistoryQuery
{
    public function __construct(
        public readonly string $dateFrom,
        public readonly string $dateTo,
        public readonly int $page = 1,
        public readonly int $perPage = 20,
        public readonly string $sortBy = 'date',
        public readonly string $sortOrder = 'DESC',
    ) {
    }
}
