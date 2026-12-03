<?php

if (!defined('_PS_VERSION_')) {
    exit;
}

class ProductPriceOfferOfferModuleFrontController extends ModuleFrontController
{
    /** @var ProductPriceOffer */
    public $module;
    public $ssl = true;
    private ?array $offer = null;
    private array $values = [];
    private ?string $ticket = null;
    private bool $received = false;

    public function setMedia()
    {
        parent::setMedia();
        $this->module->addStyles();
    }

    public function postProcess()
    {
        header('Cache-Control: private, no-store');
        $rawId = Tools::getValue('id_product');
        $this->offer = is_scalar($rawId) ? $this->module->productOffer((int) $rawId) : null;
        if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
            $receipt = Tools::getValue('received', '');
            $this->received = $this->offer && is_string($receipt)
                && $this->module->hasReceipt($this->offer['id'], $receipt);

            return;
        }

        $input = ProductPriceOffer::posted(...);
        $ticket = $input('ppo_ticket');
        $nonce = $this->offer ? $this->module->validTicket($this->offer['id'], $ticket) : null;
        if ($input('ppo_action') === 'copy') {
            if ($nonce && $this->offer['settings']['track']) {
                try {
                    $store = $this->module->repository();
                    if (!$store->allowCopy((string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown'))) {
                        header('Retry-After: ' . ProductPriceOfferStore::COPY_WINDOW_SECONDS);
                        http_response_code(429);
                        exit;
                    }
                    if (!$store->recordCopy($this->offer['id'], $this->module->copyBrowserId())) {
                        http_response_code(503);
                        exit;
                    }
                } catch (Throwable $exception) {
                    http_response_code(503);
                    exit;
                }
            }
            http_response_code($nonce ? 204 : 403);
            exit;
        }

        if (!$this->offer) {
            return;
        }
        if ($input('ppo_action') !== 'submit' || !$nonce) {
            $this->errors[] = 'Platnosť formulára vypršala. Skúste ho odoslať znova.';
        } else {
            $this->ticket = $ticket;
        }

        foreach (['competitor' => 12, 'url' => 2000, 'price' => 15, 'email' => 254, 'note' => 1000] as $name => $max) {
            $value = $input('ppo_' . $name);
            if (!mb_check_encoding($value, 'UTF-8') || mb_strlen($value) > $max) {
                $this->errors[] = 'Jedno z polí obsahuje neplatný alebo príliš dlhý text.';
                $value = mb_check_encoding($value, 'UTF-8') ? mb_substr($value, 0, $max) : '';
            }
            $this->values[$name] = $value;
        }
        if ($this->errors) {
            return;
        }
        if ($input('ppo_website') !== '') {
            $this->errors[] = 'Žiadosť sa nepodarilo odoslať. Otvorte formulár znova.';

            return;
        }

        try {
            $this->handleRequest($nonce);
        } catch (Throwable $exception) {
            PrestaShopLogger::addLog('ProductPriceOffer: žiadosť sa nepodarilo spracovať.', 3);
            $this->errors[] = 'Žiadosť sa teraz nepodarilo spracovať. Skúste to znova o chvíľu.';
        }
    }

    private function handleRequest(string $nonce): void
    {
        $repo = $this->module->repository();
        $existing = $repo->request($nonce);
        if (!empty($existing['accepted'])) {
            $this->redirectToReceipt($nonce);

            return;
        }
        $competitor = null;
        foreach ($this->offer['competitors'] as $candidate) {
            if ((string) $candidate['id_competitor'] === $this->values['competitor']) {
                $competitor = $candidate;
                break;
            }
        }
        $host = ProductPriceOffer::urlDomain($this->values['url']);
        if (!$competitor) {
            $this->errors[] = 'Vyberte e-shop ponúkaný pri tomto produkte.';
        } elseif (!$host || ($host !== $competitor['domain'] && !str_ends_with($host, '.' . $competitor['domain']))) {
            $this->errors[] = 'Zadajte úplný odkaz na produkt na doméne vybraného e-shopu.';
        }

        $price = str_replace(',', '.', $this->values['price']);
        if (!preg_match('/\A[0-9]{1,10}(?:\.[0-9]{1,2})?\z/', $price) || (float) $price <= 0) {
            $this->errors[] = 'Zadajte kladnú cenu s najviac dvoma desatinnými miestami.';
        }
        if (!Validate::isEmail($this->values['email']) || preg_match('/[\r\n]/', $this->values['email'])) {
            $this->errors[] = 'Zadajte platnú e-mailovú adresu.';
        }
        if ($this->errors) {
            return;
        }
        if (!$repo->allowRequest((string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown'))) {
            $this->errors[] = 'Za poslednú hodinu prišlo príliš veľa žiadostí. Skúste to neskôr.';

            return;
        }

        $settings = $this->offer['settings'];
        $save = $settings['mode'] !== 'mail';
        $mail = $settings['mode'] !== 'store';
        $details = [
            'email' => $this->values['email'],
            'product_name' => mb_substr($this->offer['name'], 0, 255),
            'competitor_name' => $competitor['name'],
            'offer_url' => $this->values['url'],
            'offer_price' => $price,
            'currency' => $this->offer['currency'],
            'note' => $this->values['note'],
        ];

        if ($existing) {
            $canRetry = $mail && !$save && $existing['mail_status'] === 'failed' && $repo->retryMail((int) $existing['id_request']);
            if (!$canRetry) {
                if ($existing['mail_status'] === 'failed' && !$mail) {
                    $this->ticket = null;
                }
                $this->errors[] = 'Žiadosť sa práve spracúva alebo sa počas odosielania zmenili nastavenia. Skúste ju odoslať znova.';

                return;
            }
        } elseif (!$repo->createRequest($this->offer['id'], $nonce, $save, $mail, $details)) {
            if (!empty($repo->request($nonce)['accepted'])) {
                $this->redirectToReceipt($nonce);

                return;
            }
            $this->errors[] = 'Žiadosť sa ešte spracúva. Skúste to o chvíľu.';

            return;
        }

        $sent = $mail && $this->module->sendOfferMail($details, $settings['email'], $this->offer['url']);
        if ($mail && !$repo->finishMail($nonce, $sent)) {
            PrestaShopLogger::addLog('ProductPriceOffer: nepodarilo sa uložiť stav e-mailu.', 3);
        }
        if (!$save && !$sent) {
            $this->errors[] = 'Žiadosť sa nepodarilo doručiť e-mailom. Skúste ju odoslať znova neskôr.';

            return;
        }

        $this->redirectToReceipt($nonce);
    }

    private function redirectToReceipt(string $nonce): void
    {
        $id = $this->offer['id'];
        Tools::redirect($this->module->formUrl($id, ['received' => $this->module->receipt($id, $nonce)]));
    }

    public function initContent()
    {
        parent::initContent();
        if (!$this->offer) {
            http_response_code(404);
        } else {
            $this->context->smarty->assign($this->module->formVars($this->offer, $this->values, $this->ticket));
        }
        $this->context->smarty->assign([
            'ppo_available' => (bool) $this->offer,
            'ppo_received' => $this->received,
            'ppo_errors' => $this->errors,
            'ppo_field_id' => 'ppo-page',
        ]);
        $this->setTemplate('module:productpriceoffer/views/templates/front/offer.tpl');
    }
}
