<?php

declare(strict_types=1);

namespace TechMate\Module\CurrencyRate\Repository;

use TechMate\Module\CurrencyRate\QueryResult\CurrencyRateDto;
use Db;

class CurrencyRateRepository implements CurrencyRateRepositoryInterface
{
    private string $table;

    public function __construct()
    {
        $this->table = _DB_PREFIX_ . 'currencyrate_rate';
    }

    public function upsertMany(array $rates): void
    {
        foreach ($rates as $dto) {
            Db::getInstance()->insert(
                'currencyrate_rate',
                [
                    'currency_code' => pSQL($dto->currencyCode),
                    'rate' => (string) $dto->rate,
                    'date' => pSQL($dto->date),
                ],
                false,
                true,
                Db::INSERT_IGNORE
            );
        }
    }

    public function getByDateRange(string $dateFrom, string $dateTo, int $limit, int $offset, string $sortBy, string $sortOrder): array
    {
        $allowedSort = ['date', 'currency_code', 'rate'];
        $sortBy = in_array($sortBy, $allowedSort, true) ? $sortBy : 'date';
        $sortOrder = strtoupper($sortOrder) === 'ASC' ? 'ASC' : 'DESC';

        $sql = 'SELECT `currency_code`, `date`, `rate`
            FROM `' . $this->table . '`
            WHERE `date` >= \'' . pSQL($dateFrom) . '\' AND `date` <= \'' . pSQL($dateTo) . '\'
            ORDER BY `' . $sortBy . '` ' . $sortOrder . '
            LIMIT ' . (int) $offset . ', ' . (int) $limit;

        $rows = Db::getInstance()->executeS($sql);
        if (!is_array($rows)) {
            return [];
        }
        return array_map(
            fn (array $row) => new CurrencyRateDto(
                (string) $row['currency_code'],
                (string) $row['date'],
                (float) $row['rate']
            ),
            $rows
        );
    }

    public function countByDateRange(string $dateFrom, string $dateTo): int
    {
        $sql = 'SELECT COUNT(*) FROM `' . $this->table . '`
            WHERE `date` >= \'' . pSQL($dateFrom) . '\' AND `date` <= \'' . pSQL($dateTo) . '\'';
        return (int) Db::getInstance()->getValue($sql);
    }

    public function getLatestRates(): array
    {
        $sql = 'SELECT r.`currency_code`, r.`rate` FROM `' . $this->table . '` r
            INNER JOIN (SELECT `currency_code`, MAX(`date`) AS md FROM `' . $this->table . '` GROUP BY `currency_code`) t
            ON r.currency_code = t.currency_code AND r.date = t.md';
        $rows = Db::getInstance()->executeS($sql);
        if (!is_array($rows)) {
            return [];
        }
        $out = [];
        foreach ($rows as $row) {
            $out[(string) $row['currency_code']] = (float) $row['rate'];
        }
        return $out;
    }
}
