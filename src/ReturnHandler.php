<?php

declare(strict_types=1);

namespace NoCustPayPerfex;

defined('BASEPATH') or exit('No direct script access allowed');

use NoCustPay\CheckoutSession;
use Throwable;

final class ReturnHandler
{
    private const WAITING = 'Your crypto payment is waiting for confirmation. The invoice updates once NoCustPay confirms it.';

    public function __construct(
        private readonly Settings $settings,
        private readonly InvoiceStore $invoices,
        private readonly InvoiceConfirmer $confirmer,
        private readonly InvoiceLock $lock,
        private readonly Logger $logger
    ) {
    }

    public function handle(string $invoiceId, string $hash, string $sessionId): string
    {
        $invoice = $this->invoices->find($invoiceId);
        if ($invoice === null || $hash === '' || ! hash_equals((string) $invoice->hash, $hash)) {
            return site_url();
        }

        $invoiceUrl = $this->invoices->publicUrl($invoice);
        if ($sessionId === '') {
            return $invoiceUrl;
        }

        try {
            $session = $this->settings->client()->checkoutSessions->retrieve($sessionId);
            if (! $this->belongsTo($session, $invoice)) {
                return $invoiceUrl;
            }

            $this->lock->run($invoiceId, function () use ($invoiceId, $session): void {
                $current = $this->invoices->find($invoiceId);
                if ($current !== null) {
                    $this->confirmer->confirm($current, $session);
                }
            });

            if ($session->isPending()) {
                set_alert('warning', self::WAITING);
            }
        } catch (Throwable $throwable) {
            $this->logger->error(sprintf('Return for invoice %s failed: %s', $invoice->id, $throwable->getMessage()));
            set_alert('warning', self::WAITING);
        }

        return $invoiceUrl;
    }

    private function belongsTo(CheckoutSession $session, object $invoice): bool
    {
        $metadata = $session->metadata();

        return ($metadata['platform'] ?? null) === Platform::SLUG
            && ($metadata['site'] ?? null) === Platform::siteFingerprint()
            && ($metadata[Platform::INVOICE_KEY] ?? null) === (string) $invoice->id;
    }
}
