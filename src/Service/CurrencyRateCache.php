<?php

declare(strict_types=1);

namespace TechMate\Module\CurrencyRate\Service;

use TechMate\Module\CurrencyRate\QueryResult\CurrencyRateDto;
use Cache;

class CurrencyRateCache implements CurrencyRateCacheInterface
{
    private const CACHE_PREFIX = 'currencyrate_';

    public function setRates(string $key, array $rates, int $ttlSeconds): void
    {
        $payload = array_map(
            fn (CurrencyRateDto $dto) => [
                'currencyCode' => $dto->currencyCode,
                'date' => $dto->date,
                'rate' => $dto->rate,
            ],
            $rates
        );
        Cache::store(self::CACHE_PREFIX . $key, $payload);
    }

    public function getRates(string $key): ?array
    {
        $payload = Cache::retrieve(self::CACHE_PREFIX . $key);
        if (!is_array($payload)) {
            return null;
        }
        $result = [];
        foreach ($payload as $row) {
            $result[] = new CurrencyRateDto(
                (string) ($row['currencyCode'] ?? ''),
                (string) ($row['date'] ?? ''),
                (float) ($row['rate'] ?? 0)
            );
        }
        return $result;
    }

    public function invalidate(string $key): void
    {
        Cache::clean(self::CACHE_PREFIX . $key);
    }
}
