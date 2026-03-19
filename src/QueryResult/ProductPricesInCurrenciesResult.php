<?php

declare(strict_types=1);

namespace TechMate\Module\CurrencyRate\QueryResult;

final class ProductPricesInCurrenciesResult
{
    /**
     * @param array<string, float> $pricesByCurrency currencyCode => price
     */
    public function __construct(
        public readonly float $basePrice,
        public readonly string $baseCurrency,
        public readonly array $pricesByCurrency,
    ) {
    }
}
