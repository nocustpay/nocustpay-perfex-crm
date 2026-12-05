<?php

declare(strict_types=1);

namespace NoCustPayPerfex;

defined('BASEPATH') or exit('No direct script access allowed');

use CI_Controller;
use Invoices_model;
use NoCustPay\Amount;

final class InvoiceStore
{
    public function __construct(private readonly CI_Controller $ci)
    {
        $this->ci->load->model('invoices_model');
        $this->ci->load->model('clients_model');
    }

    public function find(string $id): ?object
    {
        if (! ctype_digit($id)) {
            return null;
        }

        $invoice = $this->ci->invoices_model->get($id);

        return is_object($invoice) ? $invoice : null;
    }

    public function amountDue(object $invoice): string
    {
        return Amount::format(get_invoice_total_left_to_pay($invoice->id, $invoice->total), $invoice->currency_name);
    }

    public function isPaid(object $invoice): bool
    {
        return (int) $invoice->status === Invoices_model::STATUS_PAID;
    }

    public function isCancelled(object $invoice): bool
    {
        return (int) $invoice->status === Invoices_model::STATUS_CANCELLED;
    }

    public function hasPaymentRecorded(string $paymentId): bool
    {
        return $this->ci->db->where('transactionid', $paymentId)->count_all_results(db_prefix() . 'invoicepaymentrecords') > 0;
    }

    public function reopen(object $invoice): void
    {
        $this->ci->invoices_model->unmark_as_cancelled($invoice->id);
    }

    public function publicUrl(object $invoice): string
    {
        return site_url('invoice/' . $invoice->id . '/' . $invoice->hash);
    }

    public function payerOf(object $invoice): Payer
    {
        $contactId = get_contact_user_id() ?: get_primary_contact_user_id($invoice->clientid);
        $contact = $contactId ? $this->ci->clients_model->get_contact($contactId) : null;
        $name = trim(($contact->firstname ?? '') . ' ' . ($contact->lastname ?? ''));
        $email = (string) ($contact->email ?? '');

        return new Payer($name !== '' ? $name : (string) ($invoice->client->company ?? $email), $email);
    }
}
