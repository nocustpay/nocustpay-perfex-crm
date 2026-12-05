<?php

declare(strict_types=1);

namespace NoCustPayPerfex;

defined('BASEPATH') or exit('No direct script access allowed');

use CI_Controller;

final class CredentialStore
{
    public const FIELDS = ['api_key' => 'API key', 'webhook_secret' => 'Webhook signing secret'];

    private const OPTION_PREFIX = 'paymentmethod_nocustpay_';

    public function __construct(private readonly CI_Controller $ci)
    {
        $this->ci->load->library('encryption');
    }

    /**
     * @param array<string, mixed> $posted
     */
    public function saveFilled(array $posted): void
    {
        foreach (array_keys(self::FIELDS) as $name) {
            $value = $posted[$name] ?? '';
            if (! is_string($value) || trim($value) === '') {
                continue;
            }

            update_option(self::OPTION_PREFIX . $name, $this->ci->encryption->encrypt(trim($value)));
        }
    }

    public function isSaved(string $name): bool
    {
        return (string) get_option(self::OPTION_PREFIX . $name) !== '';
    }
}
