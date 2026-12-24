<?php

namespace Junandia\Larawaba\Tests;

use Exception;
use Junandia\Larawaba\WhatsAppClient;

class WebhookVerificationTest extends TestCase
{
    public function test_verify_with_correct_token_returns_challenge(): void
    {
        $this->get('/api/whatsapp/webhook?hub_mode=subscribe&hub_verify_token=test-verify-token&hub_challenge=abc123')
            ->assertOk()
            ->assertSee('abc123');
    }

    public function test_verify_with_wrong_token_is_forbidden(): void
    {
        $this->get('/api/whatsapp/webhook?hub_mode=subscribe&hub_verify_token=wrong&hub_challenge=abc123')
            ->assertForbidden();
    }

    public function test_verify_without_token_param_is_forbidden_when_token_unset(): void
    {
        // Regresi: sebelumnya null === null membuat verifikasi lolos
        // bila WABA_VERIFY_TOKEN belum diset.
        config(['whatsapp.verify_token' => null]);

        $this->get('/api/whatsapp/webhook?hub_mode=subscribe&hub_challenge=abc123')
            ->assertForbidden();
    }

    public function test_verify_with_empty_token_is_forbidden_when_token_unset(): void
    {
        config(['whatsapp.verify_token' => '']);

        $this->get('/api/whatsapp/webhook?hub_mode=subscribe&hub_verify_token=&hub_challenge=abc123')
            ->assertForbidden();
    }

    public function test_client_verify_webhook_accepts_correct_token(): void
    {
        $client = new WhatsAppClient('token', '123456789012345', 'v27.0');

        $this->assertSame('abc123', $client->verifyWebhook('test-verify-token', 'abc123'));
    }

    public function test_client_verify_webhook_rejects_wrong_token(): void
    {
        $client = new WhatsAppClient('token', '123456789012345', 'v27.0');

        $this->expectException(Exception::class);
        $client->verifyWebhook('wrong', 'abc123');
    }

    public function test_client_verify_webhook_rejects_when_token_unset(): void
    {
        config(['whatsapp.verify_token' => null]);
        $client = new WhatsAppClient('token', '123456789012345', 'v27.0');

        $this->expectException(Exception::class);
        $client->verifyWebhook('', 'abc123');
    }
}
