<?php

declare(strict_types=1);

namespace TechMate\Module\CurrencyRate\Command;

final class SyncCurrencyRatesCommand
{
    public function __construct(
        public readonly int $days = 30,
    ) {
    }
}
