<?php

declare(strict_types=1);

namespace NoCustPayPerfex;

defined('BASEPATH') or exit('No direct script access allowed');

use App_gateway;
use NoCustPay\Client;

final class Settings
{
    public const DEFAULT_TITLE = 'Crypto (USDT, USDC, ETH, BTC)';

    public function __construct(private readonly App_gateway $gateway)
    {
    }

    public function webhookSecret(): string
    {
        return (string) $this->gateway->decryptSetting('webhook_secret');
    }

    public function isSandbox(): bool
    {
        return (string) $this->gateway->getSetting('sandbox') === '1';
    }

    public function isDebug(): bool
    {
        return (string) $this->gateway->getSetting('debug') === '1';
    }

    public function client(): Client
    {
        return Client::make((string) $this->gateway->decryptSetting('api_key'), $this->isSandbox());
    }
}
