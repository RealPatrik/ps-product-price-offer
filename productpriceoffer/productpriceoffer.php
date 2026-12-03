<?php

use PrestaShop\PrestaShop\Adapter\SymfonyContainer;
use PrestaShopBundle\Security\Admin\UserTokenManager;

if (!defined('_PS_VERSION_')) {
    exit;
}

require_once __DIR__ . '/classes/PriceOfferStore.php';

class ProductPriceOffer extends Module
{
    private const SETTINGS = 'PPO_SETTINGS';
    private const DEFAULTS = [
        'mode' => 'store',
        'email' => '',
        'title' => 'Našli ste tento produkt lacnejšie?',
        'message' => 'Vybrané produkty ponúkame lacnejšie než porovnateľné e-shopy. Ak ste našli nižšiu cenu, pošlite nám odkaz. Cenu preveríme a ozveme sa vám so zvýhodnenou ponukou.',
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
        $this->version = '0.1.1';
        $this->author = 'Patrik Kramár';
        $this->bootstrap = true;
        $this->ps_versions_compliancy = ['min' => '9.2.0', 'max' => '9.2.99'];
        parent::__construct();

        $this->displayName = 'Cenová ponuka pri kopírovaní';
        $this->description = 'Zbiera žiadosti o lepšiu cenu a meria kopírovanie názvov produktov.';
        $this->confirmUninstall = 'Odinštalovanie vymaže nastavenia, konkurentov, štatistiky aj uložené žiadosti. Ak chcete údaje ponechať, modul deaktivujte.';
    }

    public function install()
    {
        if (!ProductPriceOfferStore::install() || !parent::install()) {
            return false;
        }
        if (!$this->registerHook(['displayProductAdditionalInfo', 'displayFooterProduct', 'actionFrontControllerSetMedia'])) {
            parent::uninstall();

            return false;
        }

        return true;
    }

    public function uninstall()
    {
        // Keep the module registered, but inactive in every shop, while its data is removed.
        $error = 'Odinštalovanie modulu sa nedokončilo. Skontrolujte databázové záznamy a odinštalovanie zopakujte.';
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

        return is_array($saved) ? $saved + self::DEFAULTS : self::DEFAULTS;
    }

    public function addStyles(): void
    {
        $this->context->controller->registerStylesheet('module-productpriceoffer', 'modules/' . $this->name
            . '/views/css/offer.css', ['media' => 'all', 'priority' => 150]);
    }

    public function hookActionFrontControllerSetMedia(array $params): void
    {
        if (($this->context->controller->php_self ?? null) === 'product') {
            $this->addStyles();
            $this->context->controller->registerJavascript('module-productpriceoffer', 'modules/' . $this->name
                . '/views/js/offer.js', ['position' => 'bottom', 'priority' => 150]);
        }
    }

    public function hookDisplayProductAdditionalInfo(array $params): string
    {
        $offer = $this->offerFromHook($params);
        if (!$offer || $this->linkRendered) {
            return '';
        }

        $this->linkRendered = true;
        $this->context->smarty->assign('ppo_link_url', $this->formUrl($offer['id']));

        return $this->fetch('module:productpriceoffer/views/templates/hook/link.tpl');
    }

    public function hookDisplayFooterProduct(array $params): string
    {
        $offer = $this->offerFromHook($params);
        if (!$offer || $this->dialogRendered) {
            return '';
        }

        $this->dialogRendered = true;
        $this->context->smarty->assign($this->formVars($offer) + [
            'ppo_field_id' => 'ppo-popup',
            'ppo_link_url' => $this->linkRendered ? '' : $this->formUrl($offer['id']),
        ]);
        $this->linkRendered = true;

        return $this->fetch('module:productpriceoffer/views/templates/hook/offer.tpl');
    }

    private function offerFromHook(array $params): ?array
    {
        if (($this->context->controller->php_self ?? null) !== 'product' || Tools::getValue('action') === 'quickview') {
            return null;
        }
        $id = (int) ($params['product']['id_product'] ?? 0);

        return $id && $id === (int) Tools::getValue('id_product') ? $this->productOffer($id) : null;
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

        return ['id' => $id, 'name' => (string) $product->name, 'competitors' => $competitors, 'settings' => $settings,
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
            return Mail::send((int) $this->context->language->id, 'productpriceoffer_request', 'Žiadosť o lepšiu cenu',
                $variables, $recipient, null, null, null, null, null, _PS_MODULE_DIR_ . $this->name . '/mails/', false,
                $shopId, null, $details['email']) === true;
        } catch (Throwable $exception) {
            PrestaShopLogger::addLog('ProductPriceOffer: e-mail sa nepodarilo odoslať.', 2);

            return false;
        }
    }

    public function getContent()
    {
        if (!$this->getPermission('configure')) {
            return $this->displayError('Na nastavenie modulu nemáte oprávnenie.');
        }
        if (Shop::isFeatureActive() && Shop::getContext() !== Shop::CONTEXT_SHOP) {
            return $this->displayWarning('V prepínači multistore vyberte konkrétny obchod.');
        }

        $url = $this->context->link->getAdminLink('AdminModules', true, [], ['configure' => $this->name]);
        $categories = $this->adminCategories();
        $message = '';
        if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && self::posted('ppo_admin_action') !== '') {
            $tokens = SymfonyContainer::getInstance()?->get(UserTokenManager::class);
            if (!$tokens || !$tokens->isTokenValid()) {
                return $this->displayError('Platnosť formulára vypršala. Obnovte stránku.');
            }
            $error = $this->saveAdminAction($categories);
            if ($error === '') {
                Tools::redirectAdmin($url . '&ppo_saved=1');
            }
            $message = $this->displayError($error);
        } elseif (Tools::getValue('ppo_saved') === '1') {
            $message = $this->displayConfirmation('Zmeny boli uložené.');
        }

        $store = $this->repository();
        $competitors = $store->competitors();
        $selectedId = max(0, (int) Tools::getValue('ppo_edit'));
        $selected = ['id_competitor' => 0, 'name' => '', 'domain' => '', 'active' => 1];
        foreach ($competitors as $competitor) {
            if ((int) $competitor['id_competitor'] === $selectedId) {
                $selected = $competitor;
                break;
            }
        }
        $assignments = $store->competitorCategories();
        $selectedCategories = $assignments[$selected['id_competitor']] ?? [];
        foreach ($categories as &$category) {
            $category['selected'] = in_array((int) $category['id_category'], $selectedCategories, true);
            $depth = max(0, min(30, (int) $category['level_depth'] - 1));
            $category['indent'] = $depth ? str_repeat('—', $depth) . ' ' : '';
        }
        unset($category);
        $from = $this->validDate(Tools::getValue('ppo_from'), date('Y-m-d', strtotime('-29 days')));
        $to = $this->validDate(Tools::getValue('ppo_to'), date('Y-m-d'));
        if ($from > $to) {
            [$from, $to] = [$to, $from];
        }
        $statsPage = max(1, min(100000, (int) Tools::getValue('ppo_page')));
        $requestPage = max(1, min(100000, (int) Tools::getValue('ppo_requests')));
        [$totals, $stats] = $store->stats($from, $to, (int) $this->context->language->id, $statsPage, 25);
        // Fetch one row beyond the page to establish whether a next page exists.
        $requests = $store->requests($requestPage, 25);
        $statsUrl = $url . '&ppo_from=' . $from . '&ppo_to=' . $to;
        $this->context->smarty->assign([
            'ppo_admin_url' => $url,
            'ppo_settings' => $this->settings(),
            'ppo_competitors' => $competitors,
            'ppo_selected' => $selected,
            'ppo_categories' => $categories,
            'ppo_assigned' => $assignments,
            'ppo_from' => $from,
            'ppo_to' => $to,
            'ppo_totals' => $totals + ['copies' => 0, 'browsers' => 0, 'requests' => 0],
            'ppo_stats' => array_slice($stats, 0, 25),
            'ppo_requests' => array_slice($requests, 0, 25),
            'ppo_stats_prev' => $statsPage > 1 ? $statsUrl . '&ppo_page=' . ($statsPage - 1) . '#ppo-statistics' : '',
            'ppo_stats_next' => count($stats) > 25 ? $statsUrl . '&ppo_page=' . ($statsPage + 1) . '#ppo-statistics' : '',
            'ppo_requests_prev' => $requestPage > 1 ? $statsUrl . '&ppo_requests=' . ($requestPage - 1) . '#ppo-requests' : '',
            'ppo_requests_next' => count($requests) > 25 ? $statsUrl . '&ppo_requests=' . ($requestPage + 1) . '#ppo-requests' : '',
        ]);

        return $message . $this->fetch('module:productpriceoffer/views/templates/admin/configure.tpl');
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

    private function saveAdminAction(array $categories): string
    {
        switch (self::posted('ppo_admin_action')) {
            case 'settings':
                $settings = [];
                foreach (['mode', 'email', 'title', 'message', 'selector', 'privacy_url'] as $name) {
                    $settings[$name] = self::posted('ppo_' . $name);
                }
                $settings['track'] = self::posted('ppo_track') === '1';
                if (!in_array($settings['mode'], ['store', 'mail', 'both'], true)
                    || ($settings['mode'] !== 'store' && !Validate::isEmail($settings['email']))
                    || ($settings['email'] !== '' && !Validate::isEmail($settings['email']))) {
                    return 'Pre zvolený spôsob doručovania zadajte platnú e-mailovú adresu.';
                }
                if ($settings['title'] === '' || $settings['message'] === '' || mb_strlen($settings['title']) > 120
                    || mb_strlen($settings['message']) > 900 || mb_strlen($settings['selector']) > 250
                    || mb_strlen($settings['privacy_url']) > 2000
                    || ($settings['privacy_url'] !== '' && !self::urlDomain($settings['privacy_url']))) {
                    return 'Skontrolujte nadpis, text ponuky, selektor a adresu zásad ochrany údajov.';
                }

                return Configuration::updateValue(self::SETTINGS, base64_encode(json_encode($settings, JSON_INVALID_UTF8_SUBSTITUTE)), false,
                    null, (int) $this->context->shop->id) ? '' : 'Nastavenia sa nepodarilo uložiť.';

            case 'competitor':
                $name = self::posted('ppo_competitor_name');
                $domain = self::domain(self::posted('ppo_competitor_domain'));
                $active = self::posted('ppo_competitor_active') === '1';
                $selection = $_POST['ppo_category_ids'] ?? [];
                $ids = is_array($selection) ? array_intersect(array_column($categories, 'id_category'), array_filter($selection, 'is_string')) : [];
                if ($name === '' || mb_strlen($name) > 120 || !$domain || ($active && !$ids)) {
                    return 'Zadajte názov a doménu e-shopu. Aktívnemu e-shopu vyberte aspoň jednu kategóriu.';
                }
                $id = max(0, (int) self::posted('ppo_competitor_id'));

                return $this->repository()->saveCompetitor($id, $name, $domain, $active, $ids)
                    ? '' : 'E-shop sa nepodarilo uložiť.';

            case 'erase':
                return $this->repository()->eraseDetails((int) self::posted('ppo_request_id'))
                    ? '' : 'Údaje žiadosti sa nepodarilo vymazať.';

            case 'filter':
                $from = $this->validDate(self::posted('ppo_from'), date('Y-m-d', strtotime('-29 days')));
                $to = $this->validDate(self::posted('ppo_to'), date('Y-m-d'));
                Tools::redirectAdmin($this->context->link->getAdminLink('AdminModules', true, [],
                    ['configure' => $this->name, 'ppo_from' => $from, 'ppo_to' => $to]) . '#ppo-statistics');
                break;
        }

        return 'Neznáma akcia.';
    }
}
