<?php

declare(strict_types=1);

if (!defined('_PS_VERSION_')) {
    exit;
}

require_once __DIR__ . '/vendor/autoload.php';

class Currencyrate extends Module
{
    public const CONFIG_CACHE_TTL = 'CURRENCYRATE_CACHE_TTL';
    public const CONFIG_LAST_SYNC = 'CURRENCYRATE_LAST_SYNC';
    public const TABLE_RATE = 'currencyrate_rate';
    public const DEFAULT_CACHE_TTL = 3600;

    public function __construct()
    {
        $this->name = 'currencyrate';
        $this->tab = 'front_office_features';
        $this->version = '1.0.0';
        $this->author = 'TechMate Kamil Kołcz';
        $this->need_instance = 0;
        $this->bootstrap = true;
        parent::__construct();

        $this->displayName = $this->trans('Currency rate', [], 'Modules.Currencyrate.Admin');
        $this->description = $this->trans('Displays current and historical currency rates from NBP API.', [], 'Modules.Currencyrate.Admin');
        $this->ps_versions_compliancy = ['min' => '8.0.0', 'max' => '9.99.99'];
    }

    public function isUsingNewTranslationSystem(): bool
    {
        return true;
    }

    public function install(): bool
    {
        return parent::install()
            && $this->installTable()
            && $this->registerHook('displayProductAdditionalInfo')
            && $this->registerHook('displayReassurance')
            && $this->registerHook('displayHeader')
            && $this->registerHook('displayFooter')
            && $this->setDefaultConfig();
    }

    public function uninstall(): bool
    {
        return $this->uninstallTable()
            && Configuration::deleteByName(self::CONFIG_CACHE_TTL)
            && Configuration::deleteByName(self::CONFIG_LAST_SYNC)
            && parent::uninstall();
    }

    private function installTable(): bool
    {
        $sql = 'CREATE TABLE IF NOT EXISTS `' . _DB_PREFIX_ . self::TABLE_RATE . '` (
            `id_currencyrate_rate` int(10) unsigned NOT NULL AUTO_INCREMENT,
            `currency_code` varchar(3) NOT NULL,
            `rate` decimal(20,6) NOT NULL,
            `date` date NOT NULL,
            `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id_currencyrate_rate`),
            UNIQUE KEY `currency_date` (`currency_code`,`date`),
            KEY `date` (`date`)
        ) ENGINE=' . _MYSQL_ENGINE_ . ' DEFAULT CHARSET=utf8mb4;';

        return Db::getInstance()->execute($sql);
    }

    private function uninstallTable(): bool
    {
        return Db::getInstance()->execute('DROP TABLE IF EXISTS `' . _DB_PREFIX_ . self::TABLE_RATE . '`');
    }

    private function setDefaultConfig(): bool
    {
        return Configuration::updateValue(self::CONFIG_CACHE_TTL, (string) self::DEFAULT_CACHE_TTL)
            && Configuration::updateValue(self::CONFIG_LAST_SYNC, '');
    }

    public function getContent(): string
    {
        $output = '';
        if (Tools::isSubmit('submitCurrencyrate')) {
            $ttl = (int) Tools::getValue(self::CONFIG_CACHE_TTL);
            if ($ttl >= 60) {
                Configuration::updateValue(self::CONFIG_CACHE_TTL, (string) $ttl);
                $output .= $this->displayConfirmation($this->trans('Settings updated.', [], 'Admin.Notifications.Success'));
            } else {
                $output .= $this->displayError($this->trans('Cache TTL must be at least 60 seconds.', [], 'Modules.Currencyrate.Admin'));
            }
        }
        if (Tools::isSubmit('submitSyncRates')) {
            try {
                $handler = $this->get('currencyrate.command.sync_handler');
                if ($handler) {
                    $handler->handle(new \TechMate\Module\CurrencyRate\Command\SyncCurrencyRatesCommand(30));
                    Configuration::updateValue(self::CONFIG_LAST_SYNC, date('Y-m-d H:i:s'));
                    $output .= $this->displayConfirmation($this->trans('Rates synced successfully.', [], 'Modules.Currencyrate.Admin'));
                }
            } catch (Throwable $e) {
                PrestaShopLogger::addLog('Currencyrate sync failed: ' . $e->getMessage(), 3, $e->getCode(), 'Currencyrate', null, true);
                $output .= $this->displayError($this->trans('Sync failed: %s', [$e->getMessage()], 'Modules.Currencyrate.Admin'));
            }
        }

        return $output . $this->renderForm();
    }

    protected function renderForm(): string
    {
        $helper = new HelperForm();
        $helper->show_toolbar = false;
        $helper->table = $this->table;
        $helper->default_form_language = (int) Configuration::get('PS_LANG_DEFAULT');
        $helper->module = $this;
        $helper->submit_action = 'submitCurrencyrate';
        $helper->currentIndex = $this->context->link->getAdminLink('AdminModules', false)
            . '&configure=' . $this->name . '&tab_module=' . $this->tab . '&module_name=' . $this->name;
        $helper->token = Tools::getAdminTokenLite('AdminModules');

        $helper->tpl_vars = [
            'fields_value' => [
                self::CONFIG_CACHE_TTL => Configuration::get(self::CONFIG_CACHE_TTL) ?: self::DEFAULT_CACHE_TTL,
            ],
        ];

        $form = [
            [
                'form' => [
                    'legend' => [
                        'title' => $this->trans('Settings', [], 'Admin.Global'),
                        'icon' => 'icon-cogs',
                    ],
                    'input' => [
                        [
                            'type' => 'text',
                            'label' => $this->trans('Cache TTL (seconds)', [], 'Modules.Currencyrate.Admin'),
                            'name' => self::CONFIG_CACHE_TTL,
                            'desc' => $this->trans('Time to live for cached rates (minimum 60).', [], 'Modules.Currencyrate.Admin'),
                        ],
                    ],
                    'submit' => [
                        'title' => $this->trans('Save', [], 'Admin.Actions'),
                    ],
                ],
            ],
        ];

        $output = $helper->generateForm($form);

        $syncUrl = $helper->currentIndex . '&submitSyncRates=1&token=' . $helper->token;
        $lastSync = Configuration::get(self::CONFIG_LAST_SYNC);
        $output .= '<div class="panel"><h3>' . $this->trans('Sync rates', [], 'Modules.Currencyrate.Admin') . '</h3>';
        $output .= '<p><a href="' . $syncUrl . '" class="btn btn-primary">' . $this->trans('Fetch last 30 days from NBP', [], 'Modules.Currencyrate.Admin') . '</a></p>';
        if ($lastSync) {
            $output .= '<p>' . $this->trans('Last sync: %s', [$lastSync], 'Modules.Currencyrate.Admin') . '</p>';
        }
        $output .= '</div>';

        return $output;
    }

    /** @var bool Czy blok „Cena w innych walutach” został już wyświetlony w tym żądaniu (unika duplikatu przy 2 hookach) */
    private static $productPricesBlockRendered = false;

    public function hookDisplayProductAdditionalInfo(array $params): string
    {
        if (self::$productPricesBlockRendered) {
            return '';
        }
        $idProduct = $this->getProductIdFromParams($params);
        if ($idProduct <= 0) {
            return '';
        }
        $html = $this->renderProductPricesBlock($idProduct);
        if ($html !== '') {
            self::$productPricesBlockRendered = true;
        }
        return $html;
    }

    public function hookDisplayReassurance(array $params): string
    {
        if (self::$productPricesBlockRendered) {
            return '';
        }
        $idProduct = $this->getProductIdFromParams($params);
        if ($idProduct <= 0) {
            return '';
        }
        $html = $this->renderProductPricesBlock($idProduct);
        if ($html !== '') {
            self::$productPricesBlockRendered = true;
        }
        return $html;
    }

    private function getProductIdFromParams(array $params): int
    {
        if (isset($params['product']['id_product'])) {
            return (int) $params['product']['id_product'];
        }
        if (isset($params['product']['id'])) {
            return (int) $params['product']['id'];
        }
        $product = $this->context->smarty->getTemplateVars('product');
        if ($product !== null) {
            if (is_array($product)) {
                $id = (int) ($product['id_product'] ?? $product['id'] ?? 0);
                if ($id > 0) {
                    return $id;
                }
            }
            if (is_object($product)) {
                try {
                    if (isset($product->id_product)) {
                        return (int) $product->id_product;
                    }
                    if (isset($product->id)) {
                        return (int) $product->id;
                    }
                    if (isset($product['id_product'])) {
                        return (int) $product['id_product'];
                    }
                    if (isset($product['id'])) {
                        return (int) $product['id'];
                    }
                } catch (Throwable $e) {
                }
            }
        }
        $controller = $this->context->controller;
        if ($controller && method_exists($controller, 'getTemplateVarProduct')) {
            try {
                $p = $controller->getTemplateVarProduct();
                if (is_object($p) && isset($p['id_product'])) {
                    return (int) $p['id_product'];
                }
            } catch (Throwable $e) {
            }
        }
        $idFromRequest = (int) Tools::getValue('id_product');
        if ($idFromRequest > 0) {
            return $idFromRequest;
        }
        if (!empty($_SERVER['REQUEST_URI']) && preg_match('#[/\-](\d+)[\-\.]#', $_SERVER['REQUEST_URI'], $m)) {
            $idFromUri = (int) $m[1];
            if ($idFromUri > 0) {
                return $idFromUri;
            }
        }
        return 0;
    }

    private function renderProductPricesBlock(int $idProduct): string
    {

        try {
            $handler = $this->getProductPricesHandler();
            if (!$handler) {
                return '';
            }
            $query = new \TechMate\Module\CurrencyRate\Query\GetProductPricesInCurrenciesQuery($idProduct);
            $result = $handler->handle($query);

            $this->smarty->assign('currencyrate_product_prices', [
                'basePrice' => $result->basePrice,
                'baseCurrency' => $result->baseCurrency,
                'pricesByCurrency' => $result->pricesByCurrency,
            ]);
            return $this->fetch('module:currencyrate/views/templates/front/product_prices.tpl');
        } catch (Throwable $e) {
            if (defined('_PS_MODE_DEV_') && _PS_MODE_DEV_) {
                error_log('[currencyrate] renderProductPricesBlock: ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
            }
            return '';
        }
    }

    private function getProductPricesHandler(): ?\TechMate\Module\CurrencyRate\QueryHandler\GetProductPricesInCurrenciesHandler
    {
        try {
            if ($this->has('currencyrate.query.product_prices_in_currencies_handler')) {
                $h = $this->get('currencyrate.query.product_prices_in_currencies_handler');
                return $h instanceof \TechMate\Module\CurrencyRate\QueryHandler\GetProductPricesInCurrenciesHandler ? $h : null;
            }
        } catch (Throwable $e) {
        }
        $repository = new \TechMate\Module\CurrencyRate\Repository\CurrencyRateRepository();
        return new \TechMate\Module\CurrencyRate\QueryHandler\GetProductPricesInCurrenciesHandler($repository);
    }

    public function hookDisplayHeader(array $params): void
    {
        $this->context->controller->registerStylesheet(
            'currencyrate-front',
            'modules/' . $this->name . '/views/css/front.css',
            ['media' => 'all', 'priority' => 150]
        );
    }

    public function hookDisplayFooter(array $params): string
    {
        $this->smarty->assign('currencyrate_rates_url', $this->context->link->getModuleLink('currencyrate', 'rates'));
        return $this->fetch('module:currencyrate/views/templates/hook/footer_link.tpl');
    }
}
