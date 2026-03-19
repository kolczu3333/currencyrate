<?php

declare(strict_types=1);

namespace TechMate\Module\CurrencyRate\Query;

final class GetProductPricesInCurrenciesQuery
{
    public function __construct(
        public readonly int $productId,
    ) {
    }
}
