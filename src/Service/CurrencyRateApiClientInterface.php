<?php

declare(strict_types=1);

namespace TechMate\Module\CurrencyRate\Service;

use TechMate\Module\CurrencyRate\QueryResult\CurrencyRateDto;

interface CurrencyRateApiClientInterface
{
    /**
     * @return list<CurrencyRateDto>
     *
     * @throws \TechMate\Module\CurrencyRate\Exception\ApiException
     */
    public function fetchRatesForLastDays(int $days): array;
}
