<?php

namespace Junandia\Larawaba\Tests;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;
use Junandia\Larawaba\WhatsAppClient;
use RuntimeException;

class SendTextTest extends TestCase
{
    public function test_send_text_success(): void
    {
        Http::fake([
            'graph.facebook.com/*' => Http::response([
                'messaging_product' => 'whatsapp',
                'messages' => [['id' => 'wamid.out']],
            ], 200),
        ]);

        $client = new WhatsAppClient('test-access-token', '123456789012345', 'v27.0');
        $result = $client->sendText('628123456789', 'Halo dari Larawaba!');

        $this->assertSame('wamid.out', $result['messages'][0]['id']);
        Http::assertSent(function (Request $request) {
            return $request->url() === 'https://graph.facebook.com/v27.0/123456789012345/messages'
                && $request['messaging_product'] === 'whatsapp'
                && $request['to'] === '628123456789'
                && $request['type'] === 'text'
                && $request['text']['body'] === 'Halo dari Larawaba!'
                && $request->hasHeader('Authorization', 'Bearer test-access-token');
        });
    }

    public function test_send_text_defaults_to_graph_v27(): void
    {
        Http::fake(['graph.facebook.com/*' => Http::response(['messages' => [['id' => 'wamid.out']]], 200)]);

        $client = new WhatsAppClient('test-access-token', '123456789012345');
        $client->sendText('+628123456789', 'Halo!');

        Http::assertSent(fn (Request $request) => str_contains($request->url(), '/v27.0/')
            && $request['to'] === '628123456789');
    }

    public function test_send_text_meta_error_throws_safe_exception(): void
    {
        Http::fake([
            'graph.facebook.com/*' => Http::response([
                'error' => [
                    'message' => 'Recipient phone number not in allowed list',
                    'type' => 'OAuthException',
                    'code' => 131030,
                    'error_subcode' => 2494010,
                    'fbtrace_id' => 'trace-rahasia-jangan-bocor',
                ],
            ], 400),
        ]);

        $client = new WhatsAppClient('test-access-token', '123456789012345', 'v27.0');

        try {
            $client->sendText('628123456789', 'Halo!');
            $this->fail('Expected RuntimeException');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString('HTTP 400', $e->getMessage());
            $this->assertStringContainsString('131030', $e->getMessage());
            $this->assertStringContainsString('Recipient phone number not in allowed list', $e->getMessage());
            // Body mentah tidak boleh ikut bocor ke exception.
            $this->assertStringNotContainsString('trace-rahasia-jangan-bocor', $e->getMessage());
            $this->assertStringNotContainsString('fbtrace_id', $e->getMessage());
        }
    }

    public function test_send_text_rejects_empty_arguments_before_request(): void
    {
        Http::fake();
        $client = new WhatsAppClient('test-access-token', '123456789012345', 'v27.0');

        foreach ([['', 'Halo!'], ['628123456789', ''], ['628123456789', '   '], ['abc', 'Halo!'], ['0812-3456', 'Halo!']] as [$to, $message]) {
            try {
                $client->sendText($to, $message);
                $this->fail("Expected InvalidArgumentException for to=[{$to}] message=[{$message}]");
            } catch (InvalidArgumentException $e) {
                $this->assertNotSame('', $e->getMessage());
            }
        }

        Http::assertNothingSent();
    }

    public function test_send_text_rejects_invalid_configuration_before_request(): void
    {
        Http::fake();

        $clients = [
            new WhatsAppClient('', '123456789012345', 'v27.0'),          // token kosong
            new WhatsAppClient(null, null, null),                          // semua kosong
            new WhatsAppClient('token', 'bukan-angka', 'v27.0'),           // phone id invalid
            new WhatsAppClient('token', '123456789012345', 'v27'),        // versi invalid
            new WhatsAppClient('token', '123456789012345', '../v27.0'),   // path injection
        ];

        foreach ($clients as $client) {
            try {
                $client->sendText('628123456789', 'Halo!');
                $this->fail('Expected InvalidArgumentException');
            } catch (InvalidArgumentException $e) {
                $this->assertNotSame('', $e->getMessage());
            }
        }

        Http::assertNothingSent();
    }

    public function test_client_resolves_from_container_with_config(): void
    {
        $client = app(WhatsAppClient::class);

        $this->assertInstanceOf(WhatsAppClient::class, $client);
        $this->assertSame('v27.0', config('whatsapp.version'));
    }
}
