# Changelog

All notable changes to `junandia/larawaba` are documented here.
The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [2.0.0] - 2026-12-24

### Breaking changes
- **Webhook signature verification is now mandatory.** Webhook POSTs are rejected with `403` when `WABA_APP_SECRET` is not configured, the `X-Hub-Signature-256` header is missing, or the HMAC-SHA256 signature does not match. Set `WABA_APP_SECRET` to your Meta App Secret before upgrading.
- **`MessageReceived::$from` now contains the sender's number** (`messages[].from`). It previously contained your own business number (`metadata.display_phone_number`).
- Webhook GET verification fails closed when `WABA_VERIFY_TOKEN` is unset; previously an unset token could match a request without a token (`null === null`).
- `sendText()` validates arguments/configuration and throws `InvalidArgumentException` before sending any request; Meta API errors now throw `RuntimeException` (HTTP status + Meta error code/message) instead of a generic `Exception` containing the raw response body.

### Added
- `WABA_APP_SECRET` config (`whatsapp.app_secret`) and `WhatsAppClient::verifySignature()` for `X-Hub-Signature-256` verification using `hash_equals`.
- Laravel 12 and 13 support (`illuminate/*` `^9.0|^10.0|^11.0|^12.0|^13.0`), including the components actually used by the code (`events`, `queue`; the HTTP client ships with `illuminate/http`).
- Config is now merged via `mergeConfigFrom` and publishable via `php artisan vendor:publish --tag=larawaba-config`.
- `MessageReceived::$type` and `MessageReceived::$messageId` properties; one event is dispatched per message across all `entry`/`changes` (previously only the first change was inspected).
- `WABA_TIMEOUT` config (default 30 seconds) applied to API requests.
- Test suite (PHPUnit + Orchestra Testbench) and GitHub Actions CI across PHP 8.1–8.4 / Laravel 10–13.

### Changed
- Default Graph API version is now `v27.0` (Meta removed v20.0, previously shown in the README, on 24 September 2026).
- Timing-safe `hash_equals` comparison for the webhook verify token.
- `WhatsAppClient` constructor arguments are nullable with safe defaults, so resolving the client no longer throws a `TypeError` when configuration is missing.

### Fixed
- Payload parsing no longer errors on incomplete webhook payloads.
- Removed unused imports and an unused injected client in the webhook controller.

## [1.0.1] - 2026-04-28

### Fixed
- `WhatsAppClient.php` file name/casing now complies with PSR-4 autoloading.

## [1.0.0] - 2026-04-28

### Added
- Initial release: `WhatsAppClient::sendText()`, webhook GET verification and POST handler dispatching `MessageReceived`, auto-discovery service provider, bilingual README.

[2.0.0]: https://github.com/junandia/larawaba/releases/tag/v2.0.0
[1.0.1]: https://github.com/junandia/larawaba/releases/tag/v1.0.1
[1.0.0]: https://github.com/junandia/larawaba/releases/tag/v1.0.0
