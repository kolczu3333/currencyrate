<?php

declare(strict_types=1);

namespace TechMate\Module\CurrencyRate\QueryHandler;

use TechMate\Module\CurrencyRate\Query\GetCurrencyRatesHistoryQuery;
use TechMate\Module\CurrencyRate\QueryResult\CurrencyRatesHistoryResult;
use TechMate\Module\CurrencyRate\Repository\CurrencyRateRepositoryInterface;
use TechMate\Module\CurrencyRate\Service\CurrencyRateCacheInterface;
use PrestaShop\PrestaShop\Core\CommandBus\Attributes\AsCommandHandler;

#[AsCommandHandler]
final class GetCurrencyRatesHistoryHandler
{
    private const CACHE_KEY_PREFIX = 'history_';

    public function __construct(
        private readonly CurrencyRateRepositoryInterface $repository,
        private readonly CurrencyRateCacheInterface $cache,
        private readonly int $cacheTtl,
    ) {
    }

    public function handle(GetCurrencyRatesHistoryQuery $query): CurrencyRatesHistoryResult
    {
        $cacheKey = $this->buildCacheKey($query);
        $rates = $this->cache->getRates($cacheKey);

        if ($rates !== null) {
            $totalCount = $this->repository->countByDateRange($query->dateFrom, $query->dateTo);
            return new CurrencyRatesHistoryResult(
                $rates,
                $totalCount,
                $query->page,
                $query->perPage,
                $query->sortBy,
                $query->sortOrder
            );
        }

        $offset = ($query->page - 1) * $query->perPage;
        $rates = $this->repository->getByDateRange(
            $query->dateFrom,
            $query->dateTo,
            $query->perPage,
            $offset,
            $query->sortBy,
            $query->sortOrder
        );
        $totalCount = $this->repository->countByDateRange($query->dateFrom, $query->dateTo);

        $this->cache->setRates($cacheKey, $rates, $this->cacheTtl);

        return new CurrencyRatesHistoryResult(
            $rates,
            $totalCount,
            $query->page,
            $query->perPage,
            $query->sortBy,
            $query->sortOrder
        );
    }

    private function buildCacheKey(GetCurrencyRatesHistoryQuery $query): string
    {
        return self::CACHE_KEY_PREFIX . sprintf(
            '%s_%s_%d_%d_%s_%s',
            $query->dateFrom,
            $query->dateTo,
            $query->page,
            $query->perPage,
            $query->sortBy,
            $query->sortOrder
        );
    }
}
