<?php

defined('BASEPATH') or exit('No direct script access allowed');

use NoCustPay\Currency;
use NoCustPay\Exception\ValidationError;
use NoCustPayPerfex\InvoiceConfirmer;
use NoCustPayPerfex\InvoiceLock;
use NoCustPayPerfex\InvoiceStore;
use NoCustPayPerfex\IpnHandler;
use NoCustPayPerfex\Logger;
use NoCustPayPerfex\PaymentStarter;
use NoCustPayPerfex\Platform;
use NoCustPayPerfex\ReturnHandler;
use NoCustPayPerfex\Settings;

class Nocustpay_gateway extends App_gateway
{
    private const UNAVAILABLE = 'Crypto payment is unavailable right now, please choose another method.';

    private ?Settings $paymentSettings = null;

    private ?Logger $paymentLogger = null;

    private ?InvoiceStore $invoiceStore = null;

    public function __construct()
    {
        parent::__construct();

        $this->setId('nocustpay');
        $this->setName(Settings::DEFAULT_TITLE);
        $this->setSettings([
            [
                'name' => 'sandbox',
                'label' => 'Sandbox mode',
                'type' => 'yes_no',
                'default_value' => 0,
                'after' => '<p class="mbot15">Use your NoCustPay sandbox API key and webhook secret. Payments are simulated and no real money moves.</p>',
            ],
            [
                'name' => 'debug',
                'label' => 'Debug log',
                'type' => 'yes_no',
                'default_value' => 0,
                'after' => '<p class="mbot15">API key and webhook signing secret: <a href="' . html_escape(admin_url('nocustpay/nocustpay_credentials')) . '">set them on the credentials page</a> (never shown again once saved). Webhook URL: <code>' . html_escape(Platform::ipnUrl()) . '</code></p>',
            ],
            [
                'name' => 'currencies',
                'label' => 'settings_paymentmethod_currencies',
                'default_value' => implode(',', Currency::SUPPORTED),
            ],
        ]);
    }

    public function process_payment($data)
    {
        $invoice = $data['invoice'];

        try {
            $checkoutUrl = (new PaymentStarter($this->paymentSettings(), $this->invoiceStore()))->checkoutUrlFor($invoice, $data['amount']);
        } catch (ValidationError $error) {
            return $this->abandon($invoice, $error->getMessage(), $error);
        } catch (Throwable $error) {
            return $this->abandon($invoice, self::UNAVAILABLE, $error);
        }

        redirect($checkoutUrl);
    }

    public function ipnHandler(): IpnHandler
    {
        return new IpnHandler($this->paymentSettings(), $this->invoiceStore(), $this->confirmer(), new InvoiceLock(get_instance()), $this->paymentLogger());
    }

    public function returnHandler(): ReturnHandler
    {
        return new ReturnHandler($this->paymentSettings(), $this->invoiceStore(), $this->confirmer(), new InvoiceLock(get_instance()), $this->paymentLogger());
    }

    private function abandon(object $invoice, string $customerMessage, Throwable $cause): void
    {
        $this->paymentLogger()->failure($cause);
        set_alert('danger', $customerMessage);
        redirect($this->invoiceStore()->publicUrl($invoice));
    }

    private function confirmer(): InvoiceConfirmer
    {
        return new InvoiceConfirmer($this->paymentLogger(), $this, $this->invoiceStore());
    }

    private function paymentSettings(): Settings
    {
        return $this->paymentSettings ??= new Settings($this);
    }

    private function paymentLogger(): Logger
    {
        return $this->paymentLogger ??= new Logger($this->paymentSettings());
    }

    private function invoiceStore(): InvoiceStore
    {
        return $this->invoiceStore ??= new InvoiceStore(get_instance());
    }
}
