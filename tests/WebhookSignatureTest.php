<?php

namespace Junandia\Larawaba\Tests;

use Illuminate\Support\Facades\Event;
use Junandia\Larawaba\Events\MessageReceived;
use Junandia\Larawaba\WhatsAppClient;

class WebhookSignatureTest extends TestCase
{
    public function test_valid_signature_dispatches_message_received(): void
    {
        Event::fake();
        $raw = json_encode($this->messagePayload());

        $this->call('POST', '/api/whatsapp/webhook', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_HUB_SIGNATURE_256' => $this->sign($raw),
        ], $raw)->assertOk()->assertSee('EVENT_RECEIVED');

        Event::assertDispatched(MessageReceived::class, function (MessageReceived $event) {
            // $from harus pengirim, bukan nomor bisnis (display_phone_number).
            return $event->from === '628123456789'
                && $event->message === 'Halo!'
                && $event->type === 'text'
                && $event->messageId === 'wamid.HBgLNjI4MTIzNDU2Nzg5';
        });
    }

    public function test_invalid_signature_is_rejected(): void
    {
        Event::fake();
        $raw = json_encode($this->messagePayload());

        $this->call('POST', '/api/whatsapp/webhook', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_HUB_SIGNATURE_256' => $this->sign($raw, 'secret-yang-salah'),
        ], $raw)->assertForbidden();

        Event::assertNotDispatched(MessageReceived::class);
    }

    public function test_missing_signature_header_is_rejected(): void
    {
        Event::fake();
        $raw = json_encode($this->messagePayload());

        $this->call('POST', '/api/whatsapp/webhook', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], $raw)->assertForbidden();

        Event::assertNotDispatched(MessageReceived::class);
    }

    public function test_webhook_rejected_when_app_secret_not_configured(): void
    {
        // Signature wajib sejak v2.0.0: tanpa WABA_APP_SECRET semua POST ditolak.
        config(['whatsapp.app_secret' => null]);
        Event::fake();
        $raw = json_encode($this->messagePayload());

        $this->call('POST', '/api/whatsapp/webhook', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_HUB_SIGNATURE_256' => $this->sign($raw),
        ], $raw)->assertForbidden();

        Event::assertNotDispatched(MessageReceived::class);
    }

    public function test_tampered_body_is_rejected(): void
    {
        Event::fake();
        $raw = json_encode($this->messagePayload());
        $signature = $this->sign($raw);
        $tampered = json_encode($this->messagePayload('628000000000', 'palsu'));

        $this->call('POST', '/api/whatsapp/webhook', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_HUB_SIGNATURE_256' => $signature,
        ], $tampered)->assertForbidden();

        Event::assertNotDispatched(MessageReceived::class);
    }

    public function test_message_in_second_entry_is_dispatched(): void
    {
        Event::fake();
        $payload = $this->messagePayload();
        // Entry pertama hanya status, pesan ada di entry kedua.
        array_unshift($payload['entry'], [
            'id' => '111',
            'changes' => [[
                'field' => 'messages',
                'value' => ['statuses' => [['id' => 'wamid.x', 'status' => 'delivered']]],
            ]],
        ]);
        $raw = json_encode($payload);

        $this->call('POST', '/api/whatsapp/webhook', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_HUB_SIGNATURE_256' => $this->sign($raw),
        ], $raw)->assertOk();

        Event::assertDispatchedTimes(MessageReceived::class, 1);
    }

    public function test_status_payload_returns_ok_without_event(): void
    {
        Event::fake();
        $raw = json_encode([
            'object' => 'whatsapp_business_account',
            'entry' => [[
                'id' => '987654321',
                'changes' => [[
                    'field' => 'messages',
                    'value' => [
                        'messaging_product' => 'whatsapp',
                        'statuses' => [['id' => 'wamid.x', 'status' => 'read', 'recipient_id' => '628123456789']],
                    ],
                ]],
            ]],
        ]);

        $this->call('POST', '/api/whatsapp/webhook', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_HUB_SIGNATURE_256' => $this->sign($raw),
        ], $raw)->assertOk();

        Event::assertNotDispatched(MessageReceived::class);
    }

    public function test_client_verify_signature(): void
    {
        $client = new WhatsAppClient('token', '123456789012345', 'v27.0');
        $raw = '{"object":"whatsapp_business_account"}';

        $this->assertTrue($client->verifySignature($raw, $this->sign($raw)));
        $this->assertFalse($client->verifySignature($raw, $this->sign($raw, 'salah')));
        $this->assertFalse($client->verifySignature($raw, null));
        $this->assertFalse($client->verifySignature($raw, ''));

        config(['whatsapp.app_secret' => null]);
        $this->assertFalse($client->verifySignature($raw, $this->sign($raw)));
    }
}
