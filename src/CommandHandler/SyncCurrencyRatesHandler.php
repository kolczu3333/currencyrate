<?php

declare(strict_types=1);

namespace TechMate\Module\CurrencyRate\CommandHandler;

use TechMate\Module\CurrencyRate\Command\SyncCurrencyRatesCommand;
use TechMate\Module\CurrencyRate\Exception\ApiException;
use TechMate\Module\CurrencyRate\Repository\CurrencyRateRepositoryInterface;
use TechMate\Module\CurrencyRate\Service\CurrencyRateApiClientInterface;
use TechMate\Module\CurrencyRate\Service\CurrencyRateCacheInterface;
use PrestaShop\PrestaShop\Core\CommandBus\Attributes\AsCommandHandler;

#[AsCommandHandler]
final class SyncCurrencyRatesHandler
{
    private const CACHE_KEY_HISTORY_PREFIX = 'history*';

    public function __construct(
        private readonly CurrencyRateApiClientInterface $apiClient,
        private readonly CurrencyRateRepositoryInterface $repository,
        private readonly CurrencyRateCacheInterface $cache,
    ) {
    }

    public function handle(SyncCurrencyRatesCommand $command): void
    {
        $rates = $this->apiClient->fetchRatesForLastDays($command->days);
        $this->repository->upsertMany($rates);
        $this->cache->invalidate(self::CACHE_KEY_HISTORY_PREFIX);
    }
}
