<?php

declare(strict_types=1);

use TechMate\Module\CurrencyRate\Query\GetCurrencyRatesHistoryQuery;
use TechMate\Module\CurrencyRate\QueryHandler\GetCurrencyRatesHistoryHandler;
use TechMate\Module\CurrencyRate\QueryResult\CurrencyRatesHistoryResult;
use TechMate\Module\CurrencyRate\Repository\CurrencyRateRepository;
use TechMate\Module\CurrencyRate\Service\CurrencyRateCache;

if (!defined('_PS_VERSION_')) {
    exit;
}

class CurrencyrateRatesModuleFrontController extends ModuleFrontController
{
    public const PER_PAGE = 20;

    public function initContent(): void
    {
        parent::initContent();

        $page = max(1, (int) Tools::getValue('page'));
        $sortBy = Tools::getValue('sort', 'date');
        $sortOrder = strtolower(Tools::getValue('order', 'desc')) === 'asc' ? 'ASC' : 'DESC';

        $dateTo = date('Y-m-d');
        $dateFrom = date('Y-m-d', strtotime('-30 days'));

        $handler = $this->getHistoryHandler();
        if (!$handler) {
            $this->setTemplate('module:currencyrate/views/templates/front/rates_empty.tpl');
            return;
        }

        $query = new GetCurrencyRatesHistoryQuery(
            $dateFrom,
            $dateTo,
            $page,
            self::PER_PAGE,
            $sortBy,
            $sortOrder
        );
        $result = $handler->handle($query);

        $ratesForTemplate = array_map(
            fn ($dto) => ['date' => $dto->date, 'currencyCode' => $dto->currencyCode, 'rate' => $dto->rate],
            $result->rates
        );

        $this->context->smarty->assign([
            'currencyrate_rates' => $ratesForTemplate,
            'currencyrate_total' => $result->totalCount,
            'currencyrate_page' => $result->page,
            'currencyrate_per_page' => $result->perPage,
            'currencyrate_sort_by' => $result->sortBy,
            'currencyrate_sort_order' => $result->sortOrder,
            'currencyrate_pagination' => $this->buildPagination($result),
            'currencyrate_url' => $this->context->link->getModuleLink('currencyrate', 'rates', [], true),
        ]);
        $this->setTemplate('module:currencyrate/views/templates/front/rates.tpl');
    }

    private function getHistoryHandler(): ?GetCurrencyRatesHistoryHandler
    {
        try {
            if ($this->module->has('currencyrate.query.history_handler')) {
                $h = $this->module->get('currencyrate.query.history_handler');
                return $h instanceof GetCurrencyRatesHistoryHandler ? $h : null;
            }
        } catch (\Throwable $e) {
        }
        $repository = new CurrencyRateRepository();
        $cache = new CurrencyRateCache();
        $cacheTtl = (int) (\Configuration::get(\Currencyrate::CONFIG_CACHE_TTL) ?: \Currencyrate::DEFAULT_CACHE_TTL);
        return new GetCurrencyRatesHistoryHandler($repository, $cache, $cacheTtl);
    }

    /**
     * @return array{current: int, total_pages: int, prev_url: string|null, next_url: string|null}
     */
    private function buildPagination(CurrencyRatesHistoryResult $result): array
    {
        $totalPages = $result->perPage > 0 ? (int) ceil($result->totalCount / $result->perPage) : 0;
        $baseUrl = $this->context->link->getModuleLink('currencyrate', 'rates', [], true);
        $params = ['sort' => $result->sortBy, 'order' => $result->sortOrder];

        return [
            'current' => $result->page,
            'total_pages' => $totalPages,
            'prev_url' => $result->page > 1 ? $baseUrl . '?' . http_build_query(array_merge($params, ['page' => $result->page - 1])) : null,
            'next_url' => $result->page < $totalPages ? $baseUrl . '?' . http_build_query(array_merge($params, ['page' => $result->page + 1])) : null,
        ];
    }
}
