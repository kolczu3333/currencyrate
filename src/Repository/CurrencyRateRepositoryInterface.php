<?php

declare(strict_types=1);

namespace TechMate\Module\CurrencyRate\Repository;

use TechMate\Module\CurrencyRate\QueryResult\CurrencyRateDto;

interface CurrencyRateRepositoryInterface
{
    /**
     * @param list<CurrencyRateDto> $rates
     */
    public function upsertMany(array $rates): void;

    /**
     * @return list<CurrencyRateDto>
     */
    public function getByDateRange(string $dateFrom, string $dateTo, int $limit, int $offset, string $sortBy, string $sortOrder): array;

    public function countByDateRange(string $dateFrom, string $dateTo): int;

    /**
     * @return array<string, float> currencyCode => rate (latest)
     */
    public function getLatestRates(): array;
}
