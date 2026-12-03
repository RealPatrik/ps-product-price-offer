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
        if (($_SERVER['REQUEST_METHOD'] ?? '') === 'GET' && Tools::getValue('ppo_fragment') === '1') {
            header('Content-Type: text/html; charset=UTF-8');
            header('X-Robots-Tag: noindex, nofollow');
            if ($this->offer) {
                echo $this->module->renderDialog($this->offer);
            } else {
                http_response_code(404);
            }
            exit;
        }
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
            $this->errors[] = $this->module->getTranslator()->trans('The form has expired. Please submit it again.', [], 'Modules.Productpriceoffer.Shop');
        } else {
            $this->ticket = $ticket;
        }

        foreach (['competitor' => 12, 'url' => 2000, 'price' => 15, 'email' => 254, 'note' => 1000] as $name => $max) {
            $value = $input('ppo_' . $name);
            if (!mb_check_encoding($value, 'UTF-8') || mb_strlen($value) > $max) {
                $this->errors[] = $this->module->getTranslator()->trans('One of the fields contains invalid text or is too long.', [], 'Modules.Productpriceoffer.Shop');
                $value = mb_check_encoding($value, 'UTF-8') ? mb_substr($value, 0, $max) : '';
            }
            $this->values[$name] = $value;
        }
        if ($this->errors) {
            return;
        }
        if ($input('ppo_website') !== '') {
            $this->errors[] = $this->module->getTranslator()->trans('The request could not be sent. Please reopen the form.', [], 'Modules.Productpriceoffer.Shop');

            return;
        }

        try {
            $this->handleRequest($nonce);
        } catch (Throwable $exception) {
            PrestaShopLogger::addLog('ProductPriceOffer: Could not process the offer request.', 3);
            $this->errors[] = $this->module->getTranslator()->trans('We could not process your request right now. Please try again in a moment.', [], 'Modules.Productpriceoffer.Shop');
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
            $this->errors[] = $this->module->getTranslator()->trans('Select a store listed for this product.', [], 'Modules.Productpriceoffer.Shop');
        } elseif (!$host || ($host !== $competitor['domain'] && !str_ends_with($host, '.' . $competitor['domain']))) {
            $this->errors[] = $this->module->getTranslator()->trans('Enter the full product link on the domain of the selected store.', [], 'Modules.Productpriceoffer.Shop');
        }

        $price = str_replace(',', '.', $this->values['price']);
        if (ProductPriceOffer::posted('ppo_currency') !== $this->offer['currency']) {
            $this->errors[] = $this->module->getTranslator()->trans('The shop currency changed. Check the price in the displayed currency and submit the form again.', [], 'Modules.Productpriceoffer.Shop');
        }
        if (!preg_match('/\A[0-9]{1,10}(?:\.[0-9]{1,2})?\z/', $price) || (float) $price <= 0) {
            $this->errors[] = $this->module->getTranslator()->trans('Enter a positive price with no more than two decimal places.', [], 'Modules.Productpriceoffer.Shop');
        }
        if (!Validate::isEmail($this->values['email']) || preg_match('/[\r\n]/', $this->values['email'])) {
            $this->errors[] = $this->module->getTranslator()->trans('Enter a valid email address.', [], 'Modules.Productpriceoffer.Shop');
        }
        if ($this->errors) {
            return;
        }
        if (!$repo->allowRequest((string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown'))) {
            $this->errors[] = $this->module->getTranslator()->trans('Too many requests were received in the past hour. Please try again later.', [], 'Modules.Productpriceoffer.Shop');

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
        $ourPrice = Product::getPriceStatic($this->offer['id'], true, null, 2, context: $this->context);
        $metrics = [
            'report_category' => $this->offer['category_id'],
            'report_competitor' => (int) $competitor['id_competitor'],
            'report_currency' => pSQL($this->offer['currency']),
            'compared_price' => $price,
            'our_price' => null,
        ];
        if (is_numeric($ourPrice) && is_finite((float) $ourPrice) && $ourPrice >= 0 && $ourPrice < 1e18) {
            $metrics['our_price'] = number_format((float) $ourPrice, 2, '.', '');
        }

        if ($existing) {
            $canRetry = $mail && !$save && $existing['mail_status'] === 'failed' && $repo->retryMail((int) $existing['id_request'], $metrics);
            if (!$canRetry) {
                if ($existing['mail_status'] === 'failed' && !$mail) {
                    $this->ticket = null;
                }
                $this->errors[] = $this->module->getTranslator()->trans('The request is being processed or the settings changed during submission. Please try submitting it again.', [], 'Modules.Productpriceoffer.Shop');

                return;
            }
        } elseif (!$repo->createRequest($this->offer['id'], $nonce, $save, $mail, $details, $metrics)) {
            if (!empty($repo->request($nonce)['accepted'])) {
                $this->redirectToReceipt($nonce);

                return;
            }
            $this->errors[] = $this->module->getTranslator()->trans('Your request is still being processed. Please try again in a moment.', [], 'Modules.Productpriceoffer.Shop');

            return;
        }

        $sent = $mail && $this->module->sendOfferMail($details, $settings['email'], $this->offer['url']);
        if ($mail && !$repo->finishMail($nonce, $sent)) {
            PrestaShopLogger::addLog('ProductPriceOffer: Could not save the offer email status.', 3);
        }
        if (!$save && !$sent) {
            $this->errors[] = $this->module->getTranslator()->trans('The request could not be delivered by email. Please try submitting it again later.', [], 'Modules.Productpriceoffer.Shop');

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
