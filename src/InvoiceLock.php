<?php

declare(strict_types=1);

namespace NoCustPayPerfex;

defined('BASEPATH') or exit('No direct script access allowed');

use CI_Controller;
use RuntimeException;

final class InvoiceLock
{
    private const TIMEOUT_SECONDS = 10;

    public function __construct(private readonly CI_Controller $ci)
    {
    }

    /**
     * @template T
     * @param callable(): T $callback
     * @return T
     */
    public function run(string $invoiceId, callable $callback): mixed
    {
        $name = 'nocustpay_' . Platform::SLUG . '_' . $invoiceId;
        $row = $this->ci->db->query('SELECT GET_LOCK(?, ?) AS acquired', [$name, self::TIMEOUT_SECONDS])->row();
        if ((string) ($row->acquired ?? '') !== '1') {
            throw new RuntimeException(sprintf('Invoice %s is locked by another NoCustPay update', $invoiceId));
        }

        try {
            return $callback();
        } finally {
            $this->ci->db->query('SELECT RELEASE_LOCK(?)', [$name]);
        }
    }
}
