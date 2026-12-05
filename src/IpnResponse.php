<?php

declare(strict_types=1);

namespace NoCustPayPerfex;

defined('BASEPATH') or exit('No direct script access allowed');

final class IpnResponse
{
    public function __construct(public readonly int $status, public readonly string $body)
    {
    }
}
