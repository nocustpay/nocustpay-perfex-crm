# NoCustPay Crypto for Perfex CRM

Lets customers pay Perfex CRM invoices with crypto through NoCustPay. Licence: GPL-2.0-or-later.

## Requirements

- Perfex CRM Classic 3.x
- PHP 8.1+ with `ext-curl` and `ext-json`

## Install

1. Inside this folder run `composer install --no-dev --optimize-autoloader`.
2. Zip it so the zip holds one top-level folder named `nocustpay` (the module folder) with `nocustpay.php`, `config/`, `controllers/`, `libraries/`, `src/`, `views/` and `vendor/` inside; keep the `index.html` files (leave out `README.md`, `CHANGELOG.md`, `composer.json`, `composer.lock` and any `.DS_Store`; they are not needed at runtime). Setup > Modules > Upload expects that layout.
3. Upload the zip under Setup > Modules, or copy the `nocustpay` folder into the CRM's `modules/` folder, then activate **NoCustPay Crypto Payments**.

## Configure

1. Open Setup > Settings > Payment Gateways > **Crypto (USDT, USDC, ETH, BTC)**, tick Active and fill in:
   - **Sandbox mode**: off by default; calls the NoCustPay sandbox API, where payments are simulated. Enter your sandbox API key and webhook secret on the credentials page while it is on.
   - **Debug log**: off by default; writes extra lines to Utilities > Activity Log. Below it, the "credentials page" link opens `admin/nocustpay/nocustpay_credentials`, where the **API key** (needs `payments:read` and `payments:write`) and the **Webhook signing secret** (from the Webhooks page of the NoCustPay dashboard) are entered.
   - **Currencies**: pre-filled with every currency NoCustPay supports; the gateway is offered only for invoices in these currencies.
2. The webhook URL is `https://<your CRM>/nocustpay/nocustpay/ipn` (also printed under the Debug log field). It is sent to NoCustPay with every checkout session.

Why a separate credentials page: Perfex gateway settings accept only the `yes_no`, `input` and `textarea` field types ("Currently only 3 field types are accepted for gateway", perfexcrm.com/docs/classic/3.x/modules/module-as-payment-gateway/), and the documented `encrypted` option still renders a plain text `input` holding the decrypted value (closed source; observed behaviour of the bundled gateways, not verifiable here). So the two secrets are not registered as gateway settings. The module's own admin page (an `AdminController`, so Perfex enforces the staff login, plus an `is_admin()` check; the form is opened with `form_open()` for the CSRF token, as perfexcrm.com/docs/classic/3.x/modules/working-with-forms/ requires) renders two empty `type="password"` inputs, shows only whether a value is saved, and writes a value only when the field is not blank (blank keeps the saved value). Values are encrypted with CodeIgniter's encryption library into the same `paymentmethod_nocustpay_api_key` / `paymentmethod_nocustpay_webhook_secret` options that `decryptSetting()` reads.

The gateway name (what customers see in the payment list) defaults to `Crypto (USDT, USDC, ETH, BTC)`; change it with the Label field Perfex adds to every gateway. Perfex gateways have no description field.

## How it works

- `process_payment` creates a NoCustPay checkout session for the invoice balance and currency (external id `perfex-<site>-<invoice id>-<balance>-<currency>`; if NoCustPay returns an expired or cancelled session for it, a new one is created with `-<unix time>` appended, so an unpaid invoice can be retried; a session that is already paid, overpaid or underpaid sends the customer to the return route instead, and one created before the invoice is replaced like an expired one) and redirects to its `url()`. Metadata is `{"platform": "perfex", "invoice_id": "<id>", "plugin_version": "1.0.0", "site": "<fingerprint>"}`. Both `success_url` and `cancel_url` are `nocustpay/nocustpay/return?invoice=<id>&hash=<hash>`. Only the full balance can be paid with crypto; a partial amount is refused with a message.
- Webhook (`nocustpay/nocustpay/ipn`, CSRF-exempt through `config/csrf_exclude_uris.php`): verifies the signature with `Webhook::verify()` on CodeIgniter's raw body and the `X-Webhook-Signature` header (`401` when invalid), ignores other platforms and sites (`200`), answers `404` for an unknown invoice, otherwise runs the apply routine and answers `200`. A processing error, or a held lock, is logged and answered `500` so NoCustPay retries.
- Return (`nocustpay/nocustpay/return`): reads `invoice`, `hash` and `session_id` as plain strings (an array in the query string counts as empty instead of raising a `TypeError`), checks the invoice hash (empty hash rejected), retrieves the checkout session, checks its metadata names this invoice and site, runs the same apply routine and redirects to `invoice/<id>/<hash>`. A pending session shows a "waiting for confirmation" alert there. Any failure redirects untouched.
- Apply routine (`src/InvoiceConfirmer.php`), on Perfex's own payment API:
  - **Paid or overpaid:** when the currency and amount match the invoice balance, `addPayment()` records it with the session id as `transactionid`, which marks the invoice paid. A cancelled invoice is reopened (`unmark_as_cancelled`) first. A mismatch is only logged. If no payment row with that transaction id exists afterwards, an Activity Log entry says the payment could not be applied.
  - **Underpaid, expired, cancelled:** written to the Activity Log. Perfex invoices have no on-hold status, and a failed online payment leaves the invoice unpaid, so the invoice is not changed and a later paid event still completes it.
  - **Pending:** nothing changes.
- Duplicate protection is Perfex's own data: an invoice already in the paid status, or a payment record already holding the session id (`invoicepaymentrecords.transactionid`), is not changed again. The webhook and the return both run the apply routine inside a MySQL `GET_LOCK('nocustpay_perfex_<invoice id>', 10)` lock, so racing deliveries apply a payment once; if the lock is held, the return shows the waiting alert.
- API failures are written to the CodeIgniter log and the Activity Log regardless of Debug. Customers see "Crypto payment is unavailable right now, please choose another method." (a validation error shows the API's message). Perfex gateways have no admin notice, so the Activity Log entry is the admin signal; an insufficient balance reads "Your NoCustPay balance is too low; top up to keep accepting crypto."
- Logs never contain the API key, the signing secret or full request and response bodies.
- Uninstalling the module deletes its `paymentmethod_nocustpay_*` options.

## Data sent to NoCustPay

When a customer pays: the contact's name and email, the invoice balance and currency, `Invoice #<id> - <company name>`, the invoice id, the plugin version, a site fingerprint (`site`: `Site::fingerprint()` of the CRM address in `APP_BASE_URL`, the first 16 hex characters of the SHA-256 of the normalised URL) and the return and webhook URLs. The webhook and the return ignore sessions whose `site` differs, so another Perfex on the same NoCustPay account cannot touch these invoices. The API key accompanies every request. On the customer's return the module asks NoCustPay for the checkout session's status.

## Testing

Turn on Sandbox mode and use your NoCustPay sandbox API key and webhook secret, or test against the live API with a live key. NoCustPay must reach the CRM to deliver webhooks, so run it behind ngrok:

```bash
ngrok http 8080
```

Set `APP_BASE_URL` in `application/config/app-config.php` to the ngrok URL before paying an invoice, so the return and webhook URLs the module sends are public.

The module binds every checkout session to a fingerprint of `APP_BASE_URL` (scheme and host), so keep that address the same for the life of a session: a session created under one address is ignored under another. When testing with ngrok, use the ngrok URL consistently for the whole payment and webhook round trip.

Built from the official Perfex CRM Classic 3.x docs (Module as Payment Gateway, Create Custom Payment Gateway, Module Basics, Module Controllers, Module Security, Common Module Functions, Working With Forms). Perfex is closed source, so the core internals below are unverified until checked on a licensed install.

## To verify on a licensed install

- `App_gateway` exposes public `getSetting()`, `decryptSetting()` and `addPayment()`, and `addPayment(['amount', 'invoiceid', 'transactionid', 'note'])` writes an `invoicepaymentrecords` row and updates the invoice status.
- Gateway settings accept an `after` HTML key (used under Sandbox mode for its help text, and under Debug log for the credentials link and the webhook URL); if not, the URL appears only in this README.
- Settings are stored as options named `paymentmethod_nocustpay_<name>` (used by the uninstall hook), and `decryptSetting('api_key')` / `decryptSetting('webhook_secret')` read the options written by the credentials page although those two names are no longer in `setSettings()`.
- The credentials page: `admin/nocustpay/nocustpay_credentials` routes to `Nocustpay_credentials::index()`, `$this->load->view('credentials')` finds `views/credentials.php`, `is_admin()` / `access_denied()` / `set_alert()` behave as used, `update_option()` creates an option that does not exist yet, and `$this->encryption->encrypt()` output is what `decryptSetting()` decrypts. The page source never contains the saved values.
- The `currencies` setting filters the gateway by invoice currency, and the automatic Label setting renames the gateway.
- `process_payment($data)` receives `amount` and `invoice` (with `id`, `hash`, `currency_name`, `total`, `clientid`, `client->company`).
- `invoices_model->get($id)` returns an object (or nothing) with `status`, `hash` and `currency_name`; `Invoices_model::STATUS_PAID` and `STATUS_CANCELLED` exist; `unmark_as_cancelled($id)` reopens an invoice and lets `addPayment` apply to it.
- Helpers `get_invoice_total_left_to_pay()`, `get_contact_user_id()`, `get_primary_contact_user_id()`, `clients_model->get_contact()`, `set_alert()`, `log_activity()` behave as used, including `log_activity` from a request with no staff session, and a `set_alert()` from the return route shows on the invoice page.
- A controller method named `return` is routable (`nocustpay/nocustpay/return`), `App_Controller` needs no login for it, and `$this->input->raw_input_stream` holds the webhook body.
- The module init file loads before the library and controller, so the autoloaders required there are available to both.
- Setup > Modules > Upload accepts a zip with one top-level module folder.
- No activation or deactivation hook is registered (the module creates no tables), and no migration file ships for 1.0.0.

## Releasing

`.github/workflows/release.yml` builds the zip and publishes it to the CDN (`https://cdn.nocustpay.com`).

1. Bump the version in the plugin's own files and add a `## <version>` section to `CHANGELOG.md`; the workflow stops without it.
2. Push a tag `v<version>`, for example `v1.0.1`. The workflow uploads `plugins/perfex/<version>/perfex-<version>.zip` (never overwritten), refreshes `plugins/perfex/latest/perfex.zip` and this plugin's entry in `plugins/manifest.json`, and creates a GitHub release with the zip and the changelog section.

To check a build first, run the workflow by hand (Actions > release > Run workflow) with a version; "Dry run" is on by default. The `cdn` environment holds the bucket secrets `S3_ENDPOINT`, `S3_BUCKET`, `AWS_ACCESS_KEY_ID` and `AWS_SECRET_ACCESS_KEY`, and the variable `S3_REGION`.
