<?php

declare(strict_types=1);

namespace NoCustPayPerfex;

defined('BASEPATH') or exit('No direct script access allowed');

final class Payer
{
    public function __construct(public readonly string $name, public readonly string $email)
    {
    }
}
