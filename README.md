# NoCustPay for Perfex CRM

## Description

Let customers pay Perfex CRM invoices with crypto (USDT, USDC, ETH, BTC) through NoCustPay. Customers pay on the NoCustPay checkout, and the invoice is marked paid once NoCustPay confirms the payment. You can test everything in sandbox mode first.

## Requirements

- Perfex CRM Classic 3.x
- PHP 8.1 or newer with `curl` and `json`
- A NoCustPay account with an API key (`payments:read` and `payments:write`) and a webhook signing secret

## Installation

1. Download `perfex-<version>.zip` from the [latest release](https://github.com/nocustpay/nocustpay-perfex-crm/releases/latest). It is ready to install, with nothing to build; the "Source code" archives are not.
2. Open **Setup > Modules**, upload the zip and activate **NoCustPay Crypto Payments**.
3. Open **Setup > Settings > Payment Gateways > Crypto (USDT, USDC, ETH, BTC)**, tick **Active**, paste your API key and webhook signing secret from the NoCustPay dashboard and save.
