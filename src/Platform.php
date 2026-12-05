<?php

declare(strict_types=1);

namespace NoCustPayPerfex;

defined('BASEPATH') or exit('No direct script access allowed');

use NoCustPay\Site;

final class Platform
{
    public const SLUG = 'perfex';
    public const INVOICE_KEY = 'invoice_id';
    public const VERSION = '1.0.0';

    public static function siteFingerprint(): string
    {
        return Site::fingerprint(base_url());
    }

    public static function ipnUrl(): string
    {
        return site_url('nocustpay/nocustpay/ipn');
    }

    public static function returnUrl(string $invoiceId, string $hash): string
    {
        return site_url('nocustpay/nocustpay/return') . '?' . http_build_query(['invoice' => $invoiceId, 'hash' => $hash]);
    }
}
