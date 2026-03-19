<?php

declare(strict_types=1);

$root = dirname(__DIR__, 2);
if (!file_exists($root . '/config/config.inc.php')) {
    fwrite(STDERR, "PrestaShop config not found.\n");
    exit(1);
}

require_once $root . '/config/config.inc.php';

$module = Module::getInstanceByName('currencyrate');
if (!$module || !$module->active) {
    fwrite(STDERR, "Module currencyrate is not active.\n");
    exit(1);
}

$handler = null;
try {
    if (method_exists($module, 'has') && $module->has('currencyrate.command.sync_handler')) {
        $candidate = $module->get('currencyrate.command.sync_handler');
        if ($candidate instanceof \TechMate\Module\CurrencyRate\CommandHandler\SyncCurrencyRatesHandler) {
            $handler = $candidate;
        }
    }
} catch (\Throwable $e) {
    $handler = null;
}

if (!$handler) {
    $apiClient = new \TechMate\Module\CurrencyRate\Service\NbpCurrencyRateApiClient();
    $repository = new \TechMate\Module\CurrencyRate\Repository\CurrencyRateRepository();
    $cache = new \TechMate\Module\CurrencyRate\Service\CurrencyRateCache();
    $handler = new \TechMate\Module\CurrencyRate\CommandHandler\SyncCurrencyRatesHandler($apiClient, $repository, $cache);
}

try {
    $handler->handle(new \TechMate\Module\CurrencyRate\Command\SyncCurrencyRatesCommand(30));
    Configuration::updateValue('CURRENCYRATE_LAST_SYNC', date('Y-m-d H:i:s'));
    echo "OK\n";
} catch (Throwable $e) {
    fwrite(STDERR, $e->getMessage() . "\n");
    exit(1);
}
