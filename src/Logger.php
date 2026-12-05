<?php

declare(strict_types=1);

namespace NoCustPayPerfex;

defined('BASEPATH') or exit('No direct script access allowed');

use NoCustPay\Exception\InsufficientBalance;
use Throwable;

final class Logger
{
    private const PREFIX = 'NoCustPay: ';
    private const LOW_BALANCE = 'Your NoCustPay balance is too low; top up to keep accepting crypto.';

    public function __construct(private readonly Settings $settings)
    {
    }

    public function error(string $message): void
    {
        log_message('error', self::PREFIX . $message);
        log_activity(self::PREFIX . $message);
    }

    public function failure(Throwable $throwable): void
    {
        $this->error($throwable instanceof InsufficientBalance
            ? self::LOW_BALANCE
            : sprintf('%s: %s', basename(str_replace('\\', '/', $throwable::class)), $throwable->getMessage()));
    }

    public function debug(string $message): void
    {
        if (! $this->settings->isDebug()) {
            return;
        }

        log_activity(self::PREFIX . $message);
    }

    public function invoiceNote(string $invoiceId, string $note): void
    {
        log_activity(sprintf('Invoice #%s: %s', $invoiceId, $note));
    }
}
