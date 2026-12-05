<?php

declare(strict_types=1);

namespace NoCustPayPerfex;

defined('BASEPATH') or exit('No direct script access allowed');

use NoCustPay\Exception\InvalidSignature;
use NoCustPay\Webhook;
use Throwable;

final class IpnHandler
{
    public function __construct(
        private readonly Settings $settings,
        private readonly InvoiceStore $invoices,
        private readonly InvoiceConfirmer $confirmer,
        private readonly InvoiceLock $lock,
        private readonly Logger $logger
    ) {
    }

    public function handle(string $rawBody, ?string $signature): IpnResponse
    {
        try {
            $event = Webhook::verify($rawBody, $signature, $this->settings->webhookSecret());
        } catch (InvalidSignature) {
            return new IpnResponse(401, 'Invalid signature');
        }

        $payment = $event->payment();
        $invoiceId = $payment->orderReference(Platform::SLUG, Platform::INVOICE_KEY, Platform::siteFingerprint());
        if ($invoiceId === null) {
            return new IpnResponse(200, 'Ignored');
        }

        try {
            return $this->lock->run($invoiceId, function () use ($invoiceId, $payment): IpnResponse {
                $invoice = $this->invoices->find($invoiceId);
                if ($invoice === null) {
                    return new IpnResponse(404, 'Invoice not found');
                }

                $this->confirmer->confirm($invoice, $payment);

                return new IpnResponse(200, 'OK');
            });
        } catch (Throwable $throwable) {
            $this->logger->error(sprintf('IPN for invoice %s failed: %s', $invoiceId, $throwable->getMessage()));

            return new IpnResponse(500, 'Error');
        }
    }
}
