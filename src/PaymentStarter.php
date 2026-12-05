<?php

declare(strict_types=1);

namespace NoCustPayPerfex;

defined('BASEPATH') or exit('No direct script access allowed');

use NoCustPay\Amount;
use NoCustPay\Data\CreateCheckoutSessionData;
use NoCustPay\Exception\ValidationError;

final class PaymentStarter
{
    private const CLOCK_SKEW_SECONDS = 60;

    public function __construct(private readonly Settings $settings, private readonly InvoiceStore $invoices)
    {
    }

    /**
     * @param string|int|float $amount
     */
    public function checkoutUrlFor(object $invoice, $amount): string
    {
        $amountDue = $this->invoices->amountDue($invoice);
        if (Amount::format($amount, $invoice->currency_name) !== $amountDue) {
            throw new ValidationError('Crypto payments must cover the full invoice balance.');
        }

        $sessions = $this->settings->client()->checkoutSessions;
        $currency = strtoupper($invoice->currency_name);
        $externalId = sprintf('%s-%s-%s-%s-%s', Platform::SLUG, Platform::siteFingerprint(), $invoice->id, $amountDue, $currency);

        $session = $sessions->create($this->sessionFor($invoice, $amountDue, $externalId));

        $invoiceCreatedAt = strtotime((string) $invoice->datecreated);
        $sessionCreatedAt = $session->createdAt() !== null ? strtotime($session->createdAt()) : false;
        $predatesInvoice = $invoiceCreatedAt !== false && $sessionCreatedAt !== false
            && $sessionCreatedAt < $invoiceCreatedAt - self::CLOCK_SKEW_SECONDS;

        if ($predatesInvoice || $session->isExpired() || $session->isCancelled()) {
            return $sessions->create($this->sessionFor($invoice, $amountDue, $externalId . '-' . time()))->url();
        }

        if ($session->isPending()) {
            return $session->url();
        }

        return Platform::returnUrl((string) $invoice->id, (string) $invoice->hash) . '&' . http_build_query(['session_id' => $session->id()]);
    }

    private function sessionFor(object $invoice, string $amountDue, string $externalId): CreateCheckoutSessionData
    {
        $payer = $this->invoices->payerOf($invoice);
        $returnUrl = Platform::returnUrl((string) $invoice->id, (string) $invoice->hash);

        return CreateCheckoutSessionData::make($payer->name, $payer->email, $amountDue, $invoice->currency_name)
            ->withExternalId($externalId)
            ->withDescription(sprintf('Invoice #%s – %s', $invoice->id, get_option('companyname')))
            ->withSuccessUrl($returnUrl)
            ->withCancelUrl($returnUrl)
            ->withWebhookUrl(Platform::ipnUrl())
            ->withMetadata([
                'platform' => Platform::SLUG,
                Platform::INVOICE_KEY => (string) $invoice->id,
                'plugin_version' => Platform::VERSION,
                'site' => Platform::siteFingerprint(),
            ]);
    }
}
