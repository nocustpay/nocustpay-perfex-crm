<?php

declare(strict_types=1);

namespace NoCustPayPerfex;

defined('BASEPATH') or exit('No direct script access allowed');

use App_gateway;
use NoCustPay\Amount;
use NoCustPay\CheckoutSession;
use NoCustPay\Payment;

final class InvoiceConfirmer
{
    public function __construct(
        private readonly Logger $logger,
        private readonly App_gateway $gateway,
        private readonly InvoiceStore $invoices
    ) {
    }

    public function confirm(object $invoice, CheckoutSession|Payment $payment): void
    {
        $this->logger->debug(sprintf('Invoice %s, NoCustPay payment %s: %s', $invoice->id, $payment->id(), $payment->status()));

        if ($payment->isPending() || $this->invoices->hasPaymentRecorded($payment->id())) {
            return;
        }

        $invoiceId = (string) $invoice->id;
        $note = $this->noteFor($payment);

        if ($this->invoices->isPaid($invoice)) {
            $this->logger->invoiceNote($invoiceId, $note . ' The invoice is already paid.');

            return;
        }

        if (! $payment->isPaid() && ! $payment->isOverpaid()) {
            $this->logger->invoiceNote($invoiceId, $note);

            return;
        }

        $amountDue = $this->invoices->amountDue($invoice);
        if (strcasecmp($payment->currency(), $invoice->currency_name) !== 0 || ! Amount::equals($payment->amount(), $amountDue, $invoice->currency_name)) {
            $this->logger->invoiceNote($invoiceId, sprintf(
                'NoCustPay payment %s: %s %s does not match the invoice balance %s %s, not applied.',
                $payment->id(),
                $payment->amount(),
                $payment->currency(),
                $amountDue,
                $invoice->currency_name
            ));

            return;
        }

        if ($this->invoices->isCancelled($invoice)) {
            $this->invoices->reopen($invoice);
            $note .= ' Paid after the invoice was cancelled; check it before delivering.';
        }

        $this->gateway->addPayment([
            'amount' => $amountDue,
            'invoiceid' => $invoice->id,
            'transactionid' => $payment->id(),
            'note' => $note,
        ]);

        if ($this->invoices->hasPaymentRecorded($payment->id())) {
            return;
        }

        $this->logger->invoiceNote($invoiceId, sprintf('NoCustPay payment %s could not be applied in status %s; review it.', $payment->id(), $invoice->status));
    }

    private function noteFor(CheckoutSession|Payment $payment): string
    {
        $summary = sprintf('NoCustPay payment %s: %s.', $payment->id(), $payment->status());
        if (! $payment instanceof Payment) {
            return $summary;
        }

        $parts = [$summary];

        $received = $this->joined([$payment->receivedAmount(), $payment->coin()]);
        if ($received !== '') {
            $parts[] = 'Received ' . $received . ($payment->network() !== null ? ' on ' . $payment->network() : '') . '.';
        }

        $transaction = $this->joined([$payment->txHash(), $payment->explorerUrl()]);
        if ($transaction !== '') {
            $parts[] = 'Tx ' . $transaction;
        }

        return implode(' ', $parts);
    }

    /**
     * @param list<string|null> $values
     */
    private function joined(array $values): string
    {
        return implode(' ', array_filter($values, static fn (?string $value): bool => $value !== null && $value !== ''));
    }
}
