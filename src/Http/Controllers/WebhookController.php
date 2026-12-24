<?php

namespace Junandia\Larawaba\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Junandia\Larawaba\Events\MessageReceived;

class WebhookController extends Controller
{
    /**
     * GET: Verifikasi Webhook oleh Meta
     */
    public function verify(Request $request): Response
    {
        $mode = $request->query('hub_mode');
        $token = $request->query('hub_verify_token');
        $challenge = $request->query('hub_challenge');

        $expectedToken = config('whatsapp.verify_token');

        // Token yang belum diset tidak boleh pernah cocok, termasuk dengan
        // request tanpa hub_verify_token (sebelumnya null === null lolos).
        if ($mode === 'subscribe'
            && is_string($expectedToken) && $expectedToken !== ''
            && is_string($token) && hash_equals($expectedToken, $token)) {
            return response(is_string($challenge) ? $challenge : '', 200);
        }

        return response('Forbidden', 403);
    }

    /**
     * POST: Menerima Data dari Meta
     *
     * Sejak v2.0.0 verifikasi signature X-Hub-Signature-256 WAJIB:
     * request ditolak 403 bila WABA_APP_SECRET belum diset, header
     * signature hilang, atau HMAC-SHA256 tidak cocok.
     *
     * Payload status (sent/delivered/read) diterima dengan 200 tetapi
     * tidak melempar event; hanya pesan masuk yang melempar
     * MessageReceived, satu event per pesan di seluruh entry/changes.
     */
    public function handle(Request $request): Response
    {
        $appSecret = config('whatsapp.app_secret');

        if (! is_string($appSecret) || $appSecret === '') {
            Log::error('Larawaba: WABA_APP_SECRET is not configured; rejecting WhatsApp webhook. Set it to your Meta App Secret (required since v2.0.0).');

            return response('Forbidden', 403);
        }

        $signature = $request->header('X-Hub-Signature-256');
        $expected = 'sha256='.hash_hmac('sha256', $request->getContent(), $appSecret);

        if (! is_string($signature) || ! hash_equals($expected, $signature)) {
            return response('Forbidden', 403);
        }

        $payload = $request->all();

        foreach (MessageReceived::extractMessages($payload) as $message) {
            Event::dispatch(new MessageReceived($payload, $message));
        }

        return response('EVENT_RECEIVED', 200);
    }
}
