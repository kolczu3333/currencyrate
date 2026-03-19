<?php

declare(strict_types=1);

namespace TechMate\Module\CurrencyRate\QueryHandler;

use TechMate\Module\CurrencyRate\Query\GetProductPricesInCurrenciesQuery;
use TechMate\Module\CurrencyRate\QueryResult\ProductPricesInCurrenciesResult;
use TechMate\Module\CurrencyRate\Repository\CurrencyRateRepositoryInterface;
use PrestaShop\PrestaShop\Core\CommandBus\Attributes\AsCommandHandler;
use Product;
use Context;
use Validate;

#[AsCommandHandler]
final class GetProductPricesInCurrenciesHandler
{
    public function __construct(
        private readonly CurrencyRateRepositoryInterface $repository,
    ) {
    }

    public function handle(GetProductPricesInCurrenciesQuery $query): ProductPricesInCurrenciesResult
    {
        $product = new Product($query->productId);
        if (!$product->id) {
            return new ProductPricesInCurrenciesResult(0.0, '', []);
        }

        $context = Context::getContext();
        if (!$context->currency || !is_object($context->currency)) {
            return new ProductPricesInCurrenciesResult(0.0, '', []);
        }

        $basePrice = $this->getProductPrice($product, $context);
        if ($basePrice === null) {
            return new ProductPricesInCurrenciesResult(0.0, '', []);
        }

        $baseIso = $context->currency->iso_code;

        $pricesByCurrency = [$baseIso => $basePrice];
        $latestRates = $this->repository->getLatestRates();
        if (empty($latestRates)) {
            return new ProductPricesInCurrenciesResult($basePrice, $baseIso, $pricesByCurrency);
        }

        foreach ($latestRates as $code => $rateToPln) {
            if ($code === $baseIso || $rateToPln <= 0) {
                continue;
            }
            if ($baseIso === 'PLN') {
                $pricesByCurrency[$code] = round($basePrice / $rateToPln, 2);
            } else {
                $baseRate = $latestRates[$baseIso] ?? 1.0;
                $pricesByCurrency[$code] = round($basePrice * $rateToPln / $baseRate, 2);
            }
        }

        return new ProductPricesInCurrenciesResult($basePrice, $baseIso, $pricesByCurrency);
    }

    /**
     * Returns product price or null when context (e.g. cart) is missing and getPriceStatic would throw.
     */
    private function getProductPrice(Product $product, Context $context): ?float
    {
        try {
            $idCart = isset($context->cart) && is_object($context->cart) && Validate::isLoadedObject($context->cart)
                ? (int) $context->cart->id
                : null;
            $specificPriceOutput = null;
            $price = Product::getPriceStatic(
                (int) $product->id,
                true,
                null,
                6,
                null,
                false,
                true,
                1,
                false,
                null,
                $idCart,
                null,
                $specificPriceOutput,
                true,
                true,
                $context
            );
            return $price !== null ? (float) $price : null;
        } catch (\Throwable $e) {
            return null;
        }
    }
}
