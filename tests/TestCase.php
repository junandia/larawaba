<?php

namespace Junandia\Larawaba\Tests;

use Junandia\Larawaba\LarawabaServiceProvider;
use Orchestra\Testbench\TestCase as OrchestraTestCase;

abstract class TestCase extends OrchestraTestCase
{
    protected function getPackageProviders($app): array
    {
        return [LarawabaServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('whatsapp.api_token', 'test-access-token');
        $app['config']->set('whatsapp.phone_number_id', '123456789012345');
        $app['config']->set('whatsapp.verify_token', 'test-verify-token');
        $app['config']->set('whatsapp.app_secret', 'test-app-secret');
        $app['config']->set('whatsapp.version', 'v27.0');
    }

    /**
     * Payload webhook pesan teks seperti yang dikirim Meta.
     *
     * @return array<string, mixed>
     */
    protected function messagePayload(string $from = '628123456789', string $body = 'Halo!'): array
    {
        return [
            'object' => 'whatsapp_business_account',
            'entry' => [[
                'id' => '987654321',
                'changes' => [[
                    'field' => 'messages',
                    'value' => [
                        'messaging_product' => 'whatsapp',
                        'metadata' => [
                            'display_phone_number' => '628999999999',
                            'phone_number_id' => '123456789012345',
                        ],
                        'contacts' => [[
                            'profile' => ['name' => 'Pengirim'],
                            'wa_id' => $from,
                        ]],
                        'messages' => [[
                            'from' => $from,
                            'id' => 'wamid.HBgLNjI4MTIzNDU2Nzg5',
                            'timestamp' => '1766540000',
                            'type' => 'text',
                            'text' => ['body' => $body],
                        ]],
                    ],
                ]],
            ]],
        ];
    }

    protected function sign(string $rawBody, string $secret = 'test-app-secret'): string
    {
        return 'sha256='.hash_hmac('sha256', $rawBody, $secret);
    }
}
