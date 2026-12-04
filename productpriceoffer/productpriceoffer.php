<?php

use PrestaShop\PrestaShop\Adapter\SymfonyContainer;
use PrestaShop\PrestaShop\Core\Context\LegacyControllerContext;
use PrestaShopBundle\Security\Admin\UserTokenManager;

if (!defined('_PS_VERSION_')) {
    exit;
}

require_once __DIR__ . '/classes/PriceOfferStore.php';
require_once __DIR__ . '/classes/CompetitorCsv.php';

class ProductPriceOffer extends Module
{
    private const SETTINGS = 'PPO_SETTINGS';
    private const LEGACY_COPY = [
        'title' => 'Našli ste tento produkt lacnejšie?',
        'message' => 'Vybrané produkty ponúkame lacnejšie než porovnateľné e-shopy. Ak ste našli nižšiu cenu, pošlite nám odkaz. Cenu preveríme a ozveme sa vám so zvýhodnenou ponukou.',
    ];
    private const DEFAULTS = [
        'mode' => 'store',
        'email' => '',
        'texts' => [],
        'selector' => '',
        'privacy_url' => '',
        'track' => true,
    ];
    private bool $linkRendered = false;
    private bool $dialogRendered = false;
    private array $offers = [];

    public function __construct()
    {
        $this->name = 'productpriceoffer';
        $this->tab = 'pricing_promotion';
        $this->version = '0.1.5';
        $this->author = 'Patrik Kramár';
        $this->bootstrap = true;
        $this->ps_versions_compliancy = ['min' => '9.2.0', 'max' => '9.2.99'];
        parent::__construct();

        $this->displayName = $this->trans('Price offer on copy', [], 'Modules.Productpriceoffer.Admin');
        $this->description = $this->trans('Collects requests for a better price and tracks copying of product names.', [], 'Modules.Productpriceoffer.Admin');
        $this->confirmUninstall = $this->trans('Uninstalling deletes settings, competitors, statistics and saved requests. To keep the data, disable the module.', [], 'Modules.Productpriceoffer.Admin');
    }

    public function isUsingNewTranslationSystem()
    {
        return true;
    }

    public function install()
    {
        if (!ProductPriceOfferStore::install() || !parent::install()) {
            return false;
        }
        if (!$this->registerHook(['displayProductAdditionalInfo', 'displayFooterProduct', 'displayBeforeBodyClosingTag', 'actionFrontControllerSetMedia'])) {
            parent::uninstall();

            return false;
        }

        return true;
    }

    public function uninstall()
    {
        // Keep the module registered, but inactive in every shop, while its data is removed.
        $error = $this->trans('The module could not be fully uninstalled. Check the database logs and try again.', [], 'Modules.Productpriceoffer.Admin');
        try {
            if ($this->disable(true) && ProductPriceOfferStore::uninstall()
                && Configuration::deleteByName(self::SETTINGS) && parent::uninstall()) {
                return true;
            }
        } catch (Throwable $exception) {
            throw new PrestaShopException($error, 0, $exception);
        }

        // The module manager can delete the files even if uninstall() returns false.
        throw new PrestaShopException($error);
    }

    public function repository(): ProductPriceOfferStore
    {
        return new ProductPriceOfferStore((int) $this->context->shop->id);
    }

    public function settings(): array
    {
        $encoded = (string) Configuration::get(self::SETTINGS, null, null, (int) $this->context->shop->id);
        $saved = json_decode((string) base64_decode($encoded, true), true);
        if (!is_array($saved)) {
            return self::DEFAULTS;
        }
        if (!isset($saved['texts'])) {
            $default = (int) Configuration::get('PS_LANG_DEFAULT', null, null, (int) $this->context->shop->id);
            foreach (self::LEGACY_COPY as $field => $original) {
                $text = $saved[$field] ?? '';
                if ($text !== '' && $text !== $original) {
                    $saved['texts'][$default][$field] = $text;
                }
            }
        }
        unset($saved['title'], $saved['message']);

        return $saved + self::DEFAULTS;
    }

    public function addStyles(): void
    {
        $this->context->controller->registerStylesheet('module-productpriceoffer', 'modules/' . $this->name
            . '/views/css/offer.css', ['media' => 'all', 'priority' => 150]);
    }

    public function hookActionFrontControllerSetMedia(array $params): void
    {
        $offer = $this->productOffer($this->currentProductId());
        if (!$offer) {
            return;
        }

        Media::addJsDef(['productPriceOffer' => [
            'name' => $offer['name'],
            'selector' => $offer['settings']['selector'],
            'dialogUrl' => $this->formUrl($offer['id'], ['ppo_fragment' => '1']),
        ]]);
        $this->addStyles();
        $this->context->controller->registerStylesheet('module-productpriceoffer-motion', 'modules/' . $this->name
            . '/views/css/offer-motion.css', ['media' => 'all', 'priority' => 151, 'version' => $this->version]);
        // The script must stay out of the theme's unversioned CCC bundle.
        $this->context->controller->registerJavascript('module-productpriceoffer', 'modules/' . $this->name
            . '/views/js/offer.js', ['position' => 'bottom', 'priority' => 150, 'attributes' => 'defer',
                'version' => $this->version . '.' . filemtime(__DIR__ . '/views/js/offer.js')]);
    }

    public function hookDisplayProductAdditionalInfo(array $params): string
    {
        $offer = $this->offerFromHook($params);
        if (!$offer || $this->linkRendered) {
            return '';
        }

        $this->linkRendered = true;
        return $this->renderDialog($offer, $this->formUrl($offer['id']), true);
    }

    public function hookDisplayFooterProduct(array $params): string
    {
        $offer = $this->offerFromHook($params);

        return $this->renderFooterDialog($offer);
    }

    public function hookDisplayBeforeBodyClosingTag(array $params): string
    {
        if ($this->dialogRendered) {
            return '';
        }

        return $this->renderFooterDialog($this->productOffer($this->currentProductId()));
    }

    private function renderFooterDialog(?array $offer): string
    {
        if (!$offer || $this->dialogRendered) {
            return '';
        }

        $this->dialogRendered = true;
        $link = $this->linkRendered ? '' : $this->formUrl($offer['id']);
        $this->linkRendered = true;

        return $this->renderDialog($offer, $link, false);
    }

    public function renderDialog(array $offer, string $link = '', bool $inert = false): string
    {
        $this->context->smarty->assign($this->formVars($offer) + [
            'ppo_field_id' => 'ppo-popup',
            'ppo_link_url' => $link,
            'ppo_inert' => $inert,
        ]);

        return $this->fetch('module:productpriceoffer/views/templates/hook/offer.tpl');
    }

    private function offerFromHook(array $params): ?array
    {
        $id = (int) ($params['product']['id_product'] ?? 0);

        return $id && $id === $this->currentProductId() ? $this->productOffer($id) : null;
    }

    private function currentProductId(): int
    {
        if (($this->context->controller->php_self ?? null) !== 'product' || Tools::getValue('action') === 'quickview'
            || Tools::getValue('quickview') === '1') {
            return 0;
        }

        $controller = $this->context->controller;

        return method_exists($controller, 'getProduct')
            ? (int) ($controller->getProduct()?->id ?? 0)
            : (int) Tools::getValue('id_product');
    }

    public function productOffer(int $id): ?array
    {
        if (!array_key_exists($id, $this->offers)) {
            $this->offers[$id] = $this->loadOffer($id);
        }

        return $this->offers[$id];
    }

    private function loadOffer(int $id): ?array
    {
        if ($id < 1) {
            return null;
        }
        $shopId = (int) $this->context->shop->id;
        $product = new Product($id, false, (int) $this->context->language->id, $shopId);
        if (!Validate::isLoadedObject($product) || !$product->isAssociatedToShop($shopId)
            || !$product->active || !$product->show_price || !$product->checkAccess((int) $this->context->customer->id)) {
            return null;
        }

        $competitors = $this->repository()->availableCompetitors($id);
        if (!$competitors) {
            return null;
        }

        $settings = $this->settings();
        if ($settings['mode'] === 'mail' && !Validate::isEmail($settings['email'])) {
            return null;
        }
        $texts = $settings['texts'][(int) $this->context->language->id] ?? [];
        $settings['title'] = $texts['title'] ?? $this->trans('Have you found this product cheaper?', [], 'Modules.Productpriceoffer.Shop');
        $settings['message'] = $texts['message'] ?? $this->trans('We offer selected products at lower prices than comparable online stores. If you have found a lower price, send us the link. We will check the price and get back to you with a better offer.', [], 'Modules.Productpriceoffer.Shop');

        return ['id' => $id, 'name' => (string) $product->name, 'competitors' => $competitors, 'settings' => $settings,
            'category_id' => (int) $product->id_category_default,
            'currency' => (string) $this->context->currency->iso_code,
            'url' => $this->context->link->getProductLink($product)];
    }

    public function formUrl(int $id, array $params = []): string
    {
        return $this->context->link->getModuleLink($this->name, 'offer', ['id_product' => $id] + $params);
    }

    public function formVars(array $offer, array $values = [], ?string $ticket = null): array
    {
        return [
            'ppo_offer' => $offer,
            'ppo_form_url' => $this->formUrl($offer['id']),
            'ppo_ticket' => $ticket ?? $this->newTicket($offer['id']),
            'ppo_values' => $values + ['competitor' => '', 'url' => '', 'price' => '', 'email' => '', 'note' => ''],
        ];
    }

    private function browserSecret(): string
    {
        if (empty($this->context->cookie->ppo_form)) {
            $this->context->cookie->ppo_form = bin2hex(random_bytes(24));
        }

        return (string) $this->context->cookie->ppo_form;
    }

    private function signature(int $id, string $value, string $purpose): string
    {
        return hash_hmac('sha256', implode('|', [(int) $this->context->shop->id, $id, $purpose, $value, $this->browserSecret()]), _COOKIE_KEY_);
    }

    public function copyBrowserId(): string
    {
        return $this->signature(0, '', 'analytics');
    }

    public function newTicket(int $id): string
    {
        $value = time() . '.' . bin2hex(random_bytes(16));

        return $value . '.' . $this->signature($id, $value, 'form');
    }

    public function validTicket(int $id, string $ticket): ?string
    {
        if (!preg_match('/\A([0-9]{1,10})\.([a-f0-9]{32})\.([a-f0-9]{64})\z/', $ticket, $parts)
            || (int) $parts[1] > time() || (int) $parts[1] < time() - 86400
            || !hash_equals($this->signature($id, $parts[1] . '.' . $parts[2], 'form'), $parts[3])) {
            return null;
        }

        return $parts[2];
    }

    public function receipt(int $id, string $nonce): string
    {
        return $nonce . '.' . $this->signature($id, $nonce, 'received');
    }

    public function hasReceipt(int $id, string $receipt): bool
    {
        return preg_match('/\A([a-f0-9]{32})\.[a-f0-9]{64}\z/', $receipt, $parts)
            && hash_equals($this->receipt($id, $parts[1]), $receipt);
    }

    public static function posted(string $field): string
    {
        $value = $_POST[$field] ?? '';

        return is_string($value) ? trim($value) : '';
    }

    public static function urlDomain(string $url): ?string
    {
        $parts = parse_url($url);
        if (!filter_var($url, FILTER_VALIDATE_URL) || !is_array($parts) || !isset($parts['scheme'], $parts['host'])
            || !in_array(strtolower($parts['scheme']), ['http', 'https'], true)
            || isset($parts['user']) || isset($parts['pass'])) {
            return null;
        }

        return self::domain($parts['host']);
    }

    private static function domain(string $input): ?string
    {
        $input = strtolower(rtrim($input, '.'));
        if ($input !== '' && function_exists('idn_to_ascii')) {
            $input = idn_to_ascii($input, IDNA_DEFAULT, INTL_IDNA_VARIANT_UTS46);
        }
        if (!$input || !str_contains($input, '.') || filter_var($input, FILTER_VALIDATE_IP)
            || !filter_var($input, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME)) {
            return null;
        }

        return $input;
    }

    public function sendOfferMail(array $details, string $recipient, string $productUrl): bool
    {
        $shopId = (int) $this->context->shop->id;
        if ((int) Configuration::get('PS_MAIL_METHOD', null, null, $shopId) === Mail::METHOD_DISABLE
            || !Validate::isEmail($recipient)) {
            return false;
        }
        $variables = [];
        foreach ($details + ['product_url' => $productUrl] as $key => $value) {
            $variables['{' . $key . '}'] = htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            $variables['{txt_' . $key . '}'] = $value;
        }

        try {
            return Mail::send((int) $this->context->language->id, 'productpriceoffer_request', $this->trans('Request for a better price', [], 'Modules.Productpriceoffer.Shop'),
                $variables, $recipient, null, null, null, null, null, _PS_MODULE_DIR_ . $this->name . '/mails/', false,
                $shopId, null, $details['email']) === true;
        } catch (Throwable $exception) {
            PrestaShopLogger::addLog('ProductPriceOffer: Could not send the offer request email.', 2);

            return false;
        }
    }

    public function getContent()
    {
        if (!$this->getPermission('configure')) {
            return $this->displayError($this->trans('You do not have permission to configure this module.', [], 'Modules.Productpriceoffer.Admin'));
        }
        if (Shop::isFeatureActive() && Shop::getContext() !== Shop::CONTEXT_SHOP) {
            return $this->displayWarning($this->trans('Select a specific shop in the multistore switcher.', [], 'Modules.Productpriceoffer.Admin'));
        }

        $baseUrl = $this->context->link->getAdminLink('AdminModules', true, [], ['configure' => $this->name]);
        $action = ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' ? self::posted('ppo_admin_action') : '';
        $section = match ($action) {
            'competitor', 'import_competitors', 'export_competitors' => 'competitors',
            'settings' => 'settings',
            'filter' => 'statistics',
            'erase' => 'requests',
            default => Tools::getValue('ppo_section', 'settings'),
        };
        if (!in_array($section, ['settings', 'competitors', 'statistics', 'requests'], true)) {
            $section = 'settings';
        }
        $url = $baseUrl . '&ppo_section=' . $section;
        $editing = $section === 'competitors' && (Tools::getValue('ppo_edit') !== false || $action === 'competitor');
        $categories = $editing || $action === 'import_competitors' ? $this->adminCategories() : [];
        $languages = $section === 'settings' ? Language::getLanguages(false, (int) $this->context->shop->id) : [];
        $container = SymfonyContainer::getInstance();
        $message = '';
        if ($action !== '') {
            $tokens = $container?->get(UserTokenManager::class);
            if (!$tokens || !$tokens->isTokenValid()) {
                return $this->displayError($this->trans('The form has expired. Refresh the page.', [], 'Modules.Productpriceoffer.Admin'));
            }
            $error = $this->saveAdminAction($categories, $languages);
            if ($error === '') {
                $page = $action === 'erase' ? '&ppo_requests=' . max(1, min(100000, (int) Tools::getValue('ppo_requests'))) : '';
                Tools::redirectAdmin($url . $page . '&ppo_saved=1');
            }
            $message = $this->displayError($error);
        } elseif (Tools::getValue('ppo_saved') === '1') {
            $message = $this->displayConfirmation($this->trans('Changes saved.', [], 'Modules.Productpriceoffer.Admin'));
        }

        $media = $container?->get(LegacyControllerContext::class);
        $media?->addCSS($this->getPathUri() . 'views/css/admin.css');
        $media?->addJS($this->getPathUri() . 'views/js/admin.js?' . $this->version);

        $view = match ($section) {
            'competitors' => $this->adminCompetitors($editing, $action, $categories),
            'statistics' => $this->adminStatistics($url),
            'requests' => $this->adminRequests($url),
            default => ['ppo_settings' => $this->settings(), 'ppo_languages' => $languages],
        };
        $this->context->smarty->assign($view + [
            'ppo_base_url' => $baseUrl,
            'ppo_admin_url' => $url,
            'ppo_section' => $section,
        ]);

        return $message . $this->fetch('module:productpriceoffer/views/templates/admin/configure.tpl');
    }

    private function adminCompetitors(bool $editing, string $action, array $categories): array
    {
        $store = $this->repository();
        $competitors = $store->competitors();
        $assignments = $store->competitorCategories();
        if (!$editing) {
            return ['ppo_competitors' => $competitors, 'ppo_assigned' => $assignments,
                'ppo_editing' => false, 'ppo_csv_open' => $action === 'import_competitors'];
        }

        $selectedId = max(0, (int) Tools::getValue('ppo_edit'));
        $selected = ['id_competitor' => 0, 'name' => '', 'domain' => '', 'active' => 1, 'all_categories' => 0];
        foreach ($competitors as $competitor) {
            if ((int) $competitor['id_competitor'] === $selectedId) {
                $selected = $competitor;
                break;
            }
        }
        $selectedCategories = $assignments[$selected['id_competitor']] ?? [];
        if ($action === 'competitor') {
            $selected = [
                'id_competitor' => max(0, (int) self::posted('ppo_competitor_id')),
                'name' => self::posted('ppo_competitor_name'),
                'domain' => self::posted('ppo_competitor_domain'),
                'active' => self::posted('ppo_competitor_active') === '1',
                'all_categories' => self::posted('ppo_all_categories') === '1',
            ];
            $selectedCategories = array_map('intval', $this->selectedCategoryIds($categories));
        }
        foreach ($categories as &$category) {
            $category['selected'] = in_array((int) $category['id_category'], $selectedCategories, true);
            $depth = max(0, min(30, (int) $category['level_depth'] - 1));
            $category['indent'] = $depth ? str_repeat('—', $depth) . ' ' : '';
        }
        unset($category);

        return ['ppo_editing' => true, 'ppo_selected' => $selected, 'ppo_categories' => $categories];
    }

    private function adminStatistics(string $url): array
    {
        $from = $this->validDate(Tools::getValue('ppo_from'), date('Y-m-d', strtotime('-29 days')));
        $to = $this->validDate(Tools::getValue('ppo_to'), date('Y-m-d'));
        if ($from > $to) {
            [$from, $to] = [$to, $from];
        }
        $statsPage = max(1, min(100000, (int) Tools::getValue('ppo_page')));
        $store = $this->repository();
        [$totals, $stats] = $store->stats($from, $to, (int) $this->context->language->id, $statsPage, 25);
        $displayedProducts = array_slice($stats, 0, 25);
        $insights = $store->requestInsights($from, $to, (int) $this->context->language->id, array_column($displayedProducts, 'id_product'));
        $statsUrl = $url . '&ppo_from=' . $from . '&ppo_to=' . $to;

        return [
            'ppo_from' => $from,
            'ppo_to' => $to,
            'ppo_totals' => $totals + ['copies' => 0, 'browsers' => 0, 'requests' => 0],
            'ppo_stats' => $displayedProducts,
            'ppo_insights' => $insights,
            'ppo_stats_prev' => $statsPage > 1 ? $statsUrl . '&ppo_page=' . ($statsPage - 1) : '',
            'ppo_stats_next' => count($stats) > 25 ? $statsUrl . '&ppo_page=' . ($statsPage + 1) : '',
        ];
    }

    private function adminRequests(string $url): array
    {
        $page = max(1, min(100000, (int) Tools::getValue('ppo_requests')));
        $requests = $this->repository()->requests($page, 25);

        return [
            'ppo_request_url' => $url . '&ppo_requests=' . $page,
            'ppo_requests' => array_slice($requests, 0, 25),
            'ppo_requests_prev' => $page > 1 ? $url . '&ppo_requests=' . ($page - 1) : '',
            'ppo_requests_next' => count($requests) > 25 ? $url . '&ppo_requests=' . ($page + 1) : '',
        ];
    }

    private function validDate(mixed $value, string $fallback): string
    {
        if (!is_string($value) || !preg_match('/\A(20[0-9]{2})-([0-9]{2})-([0-9]{2})\z/', $value, $parts)
            || !checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1])) {
            return $fallback;
        }

        return $value;
    }

    private function adminCategories(): array
    {
        $shopId = (int) $this->context->shop->id;
        $languageId = (int) $this->context->language->id;
        return Db::getInstance()->executeS('SELECT c.id_category, cl.name, c.level_depth, c.active
            FROM `' . _DB_PREFIX_ . 'category` c
            INNER JOIN `' . _DB_PREFIX_ . 'category_shop` cs ON cs.id_category = c.id_category AND cs.id_shop = ' . $shopId . '
            INNER JOIN `' . _DB_PREFIX_ . 'category_lang` cl ON cl.id_category = c.id_category AND cl.id_shop = '
            . $shopId . ' AND cl.id_lang = ' . $languageId . ' WHERE c.id_parent > 0 ORDER BY c.nleft, c.id_category') ?: [];
    }

    private function selectedCategoryIds(array $categories): array
    {
        $selection = $_POST['ppo_category_ids'] ?? [];

        return is_array($selection) ? array_intersect(array_column($categories, 'id_category'), array_filter($selection, 'is_string')) : [];
    }

    private function saveAdminAction(array $categories, array $languages): string
    {
        switch (self::posted('ppo_admin_action')) {
            case 'settings':
                $settings = $this->settings();
                foreach (['mode', 'selector', 'privacy_url'] as $name) {
                    $settings[$name] = self::posted('ppo_' . $name);
                }
                $settings['track'] = self::posted('ppo_track') === '1';
                if ($settings['mode'] !== 'store') {
                    $settings['email'] = self::posted('ppo_email');
                }
                if (!in_array($settings['mode'], ['store', 'mail', 'both'], true)
                    || ($settings['mode'] !== 'store' && !Validate::isEmail($settings['email']))) {
                    return $this->trans('Enter a valid recipient email address for the selected delivery method.', [], 'Modules.Productpriceoffer.Admin');
                }
                if (mb_strlen($settings['selector']) > 250
                    || mb_strlen($settings['privacy_url']) > 2000
                    || ($settings['privacy_url'] !== '' && !self::urlDomain($settings['privacy_url']))) {
                    return $this->trans('Check the title, offer text, selector and privacy policy URL.', [], 'Modules.Productpriceoffer.Admin');
                }
                foreach ($languages as $language) {
                    $id = (int) $language['id_lang'];
                    foreach (['title' => 120, 'message' => 900] as $field => $limit) {
                        $text = $_POST['ppo_texts'][$id][$field] ?? null;
                        if ($text === null) {
                            continue;
                        }
                        if (!is_string($text) || !mb_check_encoding($text, 'UTF-8') || mb_strlen(trim($text)) > $limit) {
                            return $this->trans('Check the title, offer text, selector and privacy policy URL.', [], 'Modules.Productpriceoffer.Admin');
                        }
                        $text = trim($text);
                        if ($text === '') {
                            unset($settings['texts'][$id][$field]);
                        } else {
                            $settings['texts'][$id][$field] = $text;
                        }
                    }
                }

                return Configuration::updateValue(self::SETTINGS, base64_encode(json_encode($settings, JSON_INVALID_UTF8_SUBSTITUTE)), false,
                    null, (int) $this->context->shop->id) ? '' : $this->trans('Settings could not be saved.', [], 'Modules.Productpriceoffer.Admin');

            case 'import_competitors':
                return $this->importCompetitors($categories);

            case 'export_competitors':
                return $this->exportCompetitors();

            case 'competitor':
                $name = self::posted('ppo_competitor_name');
                $domain = self::domain(self::posted('ppo_competitor_domain'));
                $active = self::posted('ppo_competitor_active') === '1';
                $allCategories = self::posted('ppo_all_categories') === '1';
                $ids = $this->selectedCategoryIds($categories);
                if ($name === '' || mb_strlen($name) > 120 || !$domain) {
                    return $this->trans('Enter the store name and domain.', [], 'Modules.Productpriceoffer.Admin');
                }
                if ($active && !$allCategories && !$ids) {
                    return $this->trans('Choose all categories or select at least one category.', [], 'Modules.Productpriceoffer.Admin');
                }
                $id = max(0, (int) self::posted('ppo_competitor_id'));

                return $this->repository()->saveCompetitor($id, $name, $domain, $active, $allCategories, $ids)
                    ? '' : $this->trans('The store could not be saved.', [], 'Modules.Productpriceoffer.Admin');

            case 'erase':
                return $this->repository()->eraseDetails((int) self::posted('ppo_request_id'))
                    ? '' : $this->trans('Request details could not be erased.', [], 'Modules.Productpriceoffer.Admin');

            case 'filter':
                $from = $this->validDate(self::posted('ppo_from'), date('Y-m-d', strtotime('-29 days')));
                $to = $this->validDate(self::posted('ppo_to'), date('Y-m-d'));
                Tools::redirectAdmin($this->context->link->getAdminLink('AdminModules', true, [],
                    ['configure' => $this->name, 'ppo_section' => 'statistics', 'ppo_from' => $from, 'ppo_to' => $to]));
                break;
        }

        return $this->trans('Unknown action.', [], 'Modules.Productpriceoffer.Admin');
    }

    private function importCompetitors(array $categories): string
    {
        $file = $_FILES['ppo_competitor_csv'] ?? [];
        $path = $file['tmp_name'] ?? null;
        if (($file['error'] ?? null) !== UPLOAD_ERR_OK || !is_string($path) || !is_uploaded_file($path)
            || ($file['size'] ?? 0) > ProductPriceOfferCompetitorCsv::MAX_BYTES || !($stream = fopen($path, 'rb'))) {
            return $this->trans('Upload a UTF-8 CSV file of up to 1 MB.', [], 'Modules.Productpriceoffer.Admin');
        }

        try {
            $rows = ProductPriceOfferCompetitorCsv::read($stream);
            $categoryIds = array_fill_keys(array_column($categories, 'id_category'), true);
            foreach ($rows as &$row) {
                $domain = mb_check_encoding($row['domain'], 'UTF-8') ? self::domain($row['domain']) : null;
                if (!$domain || array_diff_key(array_fill_keys($row['category_ids'], true), $categoryIds)) {
                    throw new InvalidArgumentException('', $row['record']);
                }
                $row['domain'] = $domain;
            }
            unset($row);
            if ($this->repository()->importCompetitors($rows)) {
                return '';
            }
        } catch (LengthException $exception) {
            return $this->trans('Import up to 1,000 competitors at a time.', [], 'Modules.Productpriceoffer.Admin');
        } catch (InvalidArgumentException $exception) {
            if ($exception->getCode() > 0) {
                return $this->trans('CSV record %record% is invalid or conflicts with another store. Check the ID, name, domain, status and categories.', ['%record%' => $exception->getCode()], 'Modules.Productpriceoffer.Admin');
            }

            return $this->trans('Invalid CSV header. Use the exported file as a template.', [], 'Modules.Productpriceoffer.Admin');
        } catch (Throwable $exception) {
            PrestaShopLogger::addLog('ProductPriceOffer: competitor CSV import failed.', 3);
        } finally {
            fclose($stream);
        }

        return $this->trans('CSV import failed. The competitor list was not changed.', [], 'Modules.Productpriceoffer.Admin');
    }

    private function exportCompetitors(): string
    {
        try {
            [$competitors, $assignments] = $this->repository()->competitorsForExport();
        } catch (Throwable $exception) {
            return $this->trans('The competitor CSV could not be exported.', [], 'Modules.Productpriceoffer.Admin');
        }

        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="competitor-stores.csv"');
        header('Cache-Control: private, no-store');
        header('X-Content-Type-Options: nosniff');
        $stream = fopen('php://output', 'wb');
        ProductPriceOfferCompetitorCsv::write($stream, $competitors, $assignments);
        fclose($stream);
        exit;
    }
}
