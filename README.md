# Larawaba: WhatsApp Business Cloud API SDK for Laravel

[![License: MIT](https://img.shields.io/badge/License-MIT-yellow.svg)](https://opensource.org/licenses/MIT)
[![Latest Stable Version](https://img.shields.io/packagist/v/junandia/larawaba.svg)](https://packagist.org/packages/junandia/larawaba)
[![Tests](https://github.com/junandia/larawaba/actions/workflows/tests.yml/badge.svg)](https://github.com/junandia/larawaba/actions/workflows/tests.yml)

[English](#english) | [Bahasa Indonesia](#bahasa-indonesia)

---

<a name="english"></a>
## English

**Larawaba** is a lightweight Laravel SDK for the **WhatsApp Business Cloud API (Meta)**, with auto-discovery, automatic webhook handling with mandatory signature verification, and an event-driven architecture.

Supports Laravel 9–13 (PHP 8.1+; Laravel 13 requires PHP 8.3+).

### Features
- **Verified Webhook**: GET verification plus mandatory `X-Hub-Signature-256` HMAC verification on every POST.
- **Event-Driven**: Incoming messages dispatch the Laravel event `MessageReceived`, one event per message.
- **Fluent Messaging**: Send text messages with a single line of code.
- **Auto-Discovery**: Automatically registered in your Laravel application.

### Installation
```bash
composer require junandia/larawaba
```

### Configuration
Add your credentials to your `.env` file:
```env
WABA_TOKEN=your-meta-access-token
WABA_PHONE_ID=your-phone-number-id
WABA_VERIFY_TOKEN=your-custom-verify-token
WABA_APP_SECRET=your-meta-app-secret
WABA_GRAPH_VERSION=v27.0
```

- `WABA_APP_SECRET` is your Meta **App Secret** (App Dashboard → Settings → Basic). **Required since v2.0.0** — webhook POSTs are rejected with `403` when it is missing or the signature does not match.
- `WABA_GRAPH_VERSION` defaults to `v27.0` when unset. Note: Meta removed Graph API v20.0 on 24 September 2026, so update any old pinned version.
- Optional: `WABA_TIMEOUT` (HTTP timeout in seconds, default `30`).

Publish the config file if you want to customize it:
```bash
php artisan vendor:publish --tag=larawaba-config
```

### Webhook Setup
Register this callback URL in your Meta App Dashboard (WhatsApp → Configuration), using the same value as `WABA_VERIFY_TOKEN` as the verify token, and subscribe to the `messages` field:

```
https://your-domain.com/api/whatsapp/webhook
```

Delivery/read status payloads are acknowledged with `200` but do not dispatch an event; only incoming messages dispatch `MessageReceived`.

### Usage
#### 1. Sending Messages
```php
use Junandia\Larawaba\WhatsAppClient;

$wa = app(WhatsAppClient::class);
$wa->sendText('628123456789', 'Hello from Larawaba SDK!');
```

The recipient must be digits in international format (a leading `+` is stripped). Invalid arguments or missing configuration throw `InvalidArgumentException` before any request is sent; Meta API errors throw `RuntimeException` with the HTTP status, Meta error code, and message.

#### 2. Handling Incoming Messages (Listener)
```php
use Junandia\Larawaba\Events\MessageReceived;

class ProcessWhatsAppMessage
{
    public function handle(MessageReceived $event): void
    {
        $from = $event->from;           // Sender number, e.g. 628123456789
        $text = $event->message;        // Text body ('' for non-text messages)
        $type = $event->type;           // text, image, audio, location, ...
        $id = $event->messageId;        // Meta message id (wamid....)
        $payload = $event->payload;     // Full webhook payload
    }
}
```

Register the listener in `AppServiceProvider.php`:
```php
use Junandia\Larawaba\Events\MessageReceived;
use App\Listeners\ProcessWhatsAppMessage;
use Illuminate\Support\Facades\Event;

Event::listen(MessageReceived::class, ProcessWhatsAppMessage::class);
```

### Upgrading from v1 to v2
v2.0.0 is a breaking release focused on webhook security:

1. **Set `WABA_APP_SECRET`** in `.env` to your Meta App Secret. Without it, every webhook POST is rejected with `403` (in v1 signatures were not verified at all, so forged payloads could trigger `MessageReceived`).
2. **Update `WABA_GRAPH_VERSION`** if you pinned an old version — v20.0 was removed by Meta on 24 September 2026. The default is now `v27.0`.
3. **`MessageReceived::$from` changed meaning**: it now contains the sender's number (`messages[].from`). In v1 it incorrectly contained your own business number (`metadata.display_phone_number`). Check any listener that used `$event->from`.
4. Webhook GET verification now fails closed when `WABA_VERIFY_TOKEN` is unset (previously an unset token could match a request without a token).
5. `sendText()` validates its arguments and configuration and throws `InvalidArgumentException` before sending; Meta errors throw `RuntimeException` without the raw response body.

---

<a name="bahasa-indonesia"></a>
## Bahasa Indonesia

**Larawaba** adalah SDK Laravel yang ringan untuk **WhatsApp Business Cloud API (Meta)**, dengan *auto-discovery*, handler webhook otomatis dengan verifikasi signature wajib, dan arsitektur berbasis *event*.

Mendukung Laravel 9–13 (PHP 8.1+; Laravel 13 butuh PHP 8.3+).

### Fitur Utama
- **Webhook Terverifikasi**: Verifikasi GET plus verifikasi HMAC `X-Hub-Signature-256` yang wajib di setiap POST.
- **Event-Driven**: Pesan masuk melempar event Laravel `MessageReceived`, satu event per pesan.
- **Fluent Messaging**: Kirim pesan teks hanya dengan satu baris kode.
- **Auto-Discovery**: Otomatis terdaftar di aplikasi Laravel Anda.

### Instalasi
```bash
composer require junandia/larawaba
```

### Konfigurasi
Tambahkan kredensial WhatsApp Business Anda ke dalam file `.env`:
```env
WABA_TOKEN=token-akses-meta-anda
WABA_PHONE_ID=id-nomor-telepon-anda
WABA_VERIFY_TOKEN=token-verifikasi-custom-anda
WABA_APP_SECRET=app-secret-meta-anda
WABA_GRAPH_VERSION=v27.0
```

- `WABA_APP_SECRET` adalah **App Secret** Meta Anda (App Dashboard → Settings → Basic). **Wajib sejak v2.0.0** — webhook POST ditolak `403` bila kosong atau signature tidak cocok.
- `WABA_GRAPH_VERSION` default-nya `v27.0` bila tidak diset. Catatan: Meta mematikan Graph API v20.0 pada 24 September 2026, jadi perbarui versi lama yang masih dipin.
- Opsional: `WABA_TIMEOUT` (timeout HTTP dalam detik, default `30`).

Publish file config bila ingin menyesuaikannya:
```bash
php artisan vendor:publish --tag=larawaba-config
```

### Setup Webhook
Daftarkan URL callback ini di Meta App Dashboard (WhatsApp → Configuration), gunakan nilai yang sama dengan `WABA_VERIFY_TOKEN` sebagai verify token, lalu subscribe field `messages`:

```
https://domain-anda.com/api/whatsapp/webhook
```

Payload status (sent/delivered/read) dibalas `200` tetapi tidak melempar event; hanya pesan masuk yang melempar `MessageReceived`.

### Penggunaan
#### 1. Mengirim Pesan
```php
use Junandia\Larawaba\WhatsAppClient;

$wa = app(WhatsAppClient::class);
$wa->sendText('628123456789', 'Halo dari Larawaba SDK!');
```

Nomor tujuan harus digit format internasional (awalan `+` akan dibuang). Argumen tidak valid atau konfigurasi kosong melempar `InvalidArgumentException` sebelum request dikirim; error API Meta melempar `RuntimeException` berisi status HTTP, kode error Meta, dan pesannya.

#### 2. Menangani Pesan Masuk (Listener)
```php
use Junandia\Larawaba\Events\MessageReceived;

class ProcessWhatsAppMessage
{
    public function handle(MessageReceived $event): void
    {
        $from = $event->from;           // Nomor pengirim, mis. 628123456789
        $text = $event->message;        // Isi teks ('' untuk pesan non-teks)
        $type = $event->type;           // text, image, audio, location, ...
        $id = $event->messageId;        // ID pesan Meta (wamid....)
        $payload = $event->payload;     // Payload webhook lengkap
    }
}
```

Daftarkan listener di `AppServiceProvider.php`:
```php
use Junandia\Larawaba\Events\MessageReceived;
use App\Listeners\ProcessWhatsAppMessage;
use Illuminate\Support\Facades\Event;

Event::listen(MessageReceived::class, ProcessWhatsAppMessage::class);
```

### Migrasi dari v1 ke v2
v2.0.0 adalah rilis breaking yang fokus pada keamanan webhook:

1. **Set `WABA_APP_SECRET`** di `.env` dengan App Secret Meta Anda. Tanpa itu, semua webhook POST ditolak `403` (di v1 signature tidak diverifikasi sama sekali, sehingga payload palsu bisa memicu `MessageReceived`).
2. **Perbarui `WABA_GRAPH_VERSION`** bila Anda memin versi lama — v20.0 dimatikan Meta pada 24 September 2026. Default sekarang `v27.0`.
3. **Arti `MessageReceived::$from` berubah**: sekarang berisi nomor pengirim (`messages[].from`). Di v1 isinya keliru nomor bisnis Anda sendiri (`metadata.display_phone_number`). Periksa listener yang memakai `$event->from`.
4. Verifikasi GET webhook sekarang gagal tertutup bila `WABA_VERIFY_TOKEN` belum diset (sebelumnya token kosong bisa cocok dengan request tanpa token).
5. `sendText()` memvalidasi argumen dan konfigurasi lalu melempar `InvalidArgumentException` sebelum mengirim; error Meta melempar `RuntimeException` tanpa body respons mentah.

## License
The MIT License (MIT). See [LICENSE](LICENSE) for more information.
