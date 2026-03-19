<?php

declare(strict_types=1);

namespace TechMate\Module\CurrencyRate\Service;

use TechMate\Module\CurrencyRate\QueryResult\CurrencyRateDto;

interface CurrencyRateCacheInterface
{
    /**
     * @param list<CurrencyRateDto> $rates
     */
    public function setRates(string $key, array $rates, int $ttlSeconds): void;

    /**
     * @return list<CurrencyRateDto>|null
     */
    public function getRates(string $key): ?array;

    public function invalidate(string $key): void;
}
