<?php

defined('BASEPATH') or exit('No direct script access allowed');

/*
Module Name: NoCustPay Crypto Payments
Module URI: https://nocustpay.com
Description: Let customers pay invoices with crypto through NoCustPay.
Version: 1.0.0
Requires at least: 3.0.*
Author: NoCustPay
Author URI: https://nocustpay.com
*/

require_once __DIR__ . '/vendor/autoload.php';

register_payment_gateway('nocustpay_gateway', 'nocustpay');
register_uninstall_hook('nocustpay', 'nocustpay_uninstall');

function nocustpay_uninstall(): void
{
    $CI = &get_instance();
    $CI->db->like('name', 'paymentmethod_nocustpay_', 'after')->delete(db_prefix() . 'options');
}
