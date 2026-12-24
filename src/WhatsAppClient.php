<?php

namespace Junandia\Larawaba;

use Exception;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;
use RuntimeException;

class WhatsAppClient
{
    protected string $baseUrl = 'https://graph.facebook.com';

    protected string $token;

    protected string $phoneId;

    protected string $version;

    protected int $timeout;

    public function __construct(
        ?string $token = null,
        ?string $phoneId = null,
        ?string $version = null,
        int $timeout = 30
    ) {
        $this->token = trim((string) $token);
        $this->phoneId = trim((string) $phoneId);
        $this->version = trim((string) $version) !== '' ? trim((string) $version) : 'v27.0';
        $this->timeout = $timeout > 0 ? $timeout : 30;
    }

    /**
     * TAHAP 1: Validasi Webhook (Verification Request)
     * Meta send GET request to your URL for Verification.
     *
     * Throws when no verify token is configured, so an unset token can
     * never accidentally match an empty/missing request token.
     */
    public function verifyWebhook(string $token, string $challenge): string
    {
        $expectedToken = config('whatsapp.verify_token');

        if (! is_string($expectedToken) || $expectedToken === '' || ! hash_equals($expectedToken, $token)) {
            throw new Exception('Webhook verification failed: Token mismatch.');
        }

        return $challenge;
    }

    /**
     * Verify the X-Hub-Signature-256 header Meta sends with every webhook
     * POST. The signature is "sha256=" followed by the hex HMAC-SHA256 of
     * the raw request body, keyed with the Meta App Secret.
     *
     * Since v2.0.0 this is mandatory: without a configured app secret the
     * signature can never be considered valid.
     */
    public function verifySignature(string $rawPayload, ?string $signature): bool
    {
        $appSecret = config('whatsapp.app_secret');

        if (! is_string($appSecret) || $appSecret === '' || $signature === null || $signature === '') {
            return false;
        }

        $expected = 'sha256='.hash_hmac('sha256', $rawPayload, $appSecret);

        return hash_equals($expected, $signature);
    }

    /**
     * Send Simple Text
     *
     * @return array<string, mixed> Decoded Meta response.
     *
     * @throws InvalidArgumentException When arguments or configuration are invalid (no request is sent).
     * @throws RuntimeException When Meta returns an error response.
     */
    public function sendText(string $to, string $message): array
    {
        $to = ltrim(trim($to), '+');
        $message = trim($message);

        if ($this->token === '') {
            throw new InvalidArgumentException('WhatsApp API token is not configured (WABA_TOKEN).');
        }

        if (! preg_match('/^\d+$/', $this->phoneId)) {
            throw new InvalidArgumentException('WhatsApp phone number ID is missing or invalid (WABA_PHONE_ID must be numeric).');
        }

        if (! preg_match('/^v\d+\.\d+$/', $this->version)) {
            throw new InvalidArgumentException('WhatsApp Graph API version is invalid (WABA_GRAPH_VERSION must look like "v27.0").');
        }

        if (! preg_match('/^\d{7,15}$/', $to)) {
            throw new InvalidArgumentException('Recipient phone number must be 7-15 digits in international format without "+", spaces or dashes (e.g. 628123456789).');
        }

        if ($message === '') {
            throw new InvalidArgumentException('Message body must not be empty.');
        }

        if (mb_strlen($message) > 4096) {
            throw new InvalidArgumentException('Message body exceeds the WhatsApp text limit of 4096 characters.');
        }

        $url = "{$this->baseUrl}/{$this->version}/{$this->phoneId}/messages";

        $response = Http::withToken($this->token)
            ->timeout($this->timeout)
            ->post($url, [
                'messaging_product' => 'whatsapp',
                'to' => $to,
                'type' => 'text',
                'text' => ['body' => $message],
            ]);

        if ($response->failed()) {
            throw new RuntimeException($this->formatError($response->status(), $response->json()));
        }

        $decoded = $response->json();

        return is_array($decoded) ? $decoded : [];
    }

    /**
     * Build a safe error message from Meta's structured error payload.
     * The raw response body is never included.
     *
     * @param  mixed  $decoded
     */
    protected function formatError(int $status, $decoded): string
    {
        $error = is_array($decoded) && isset($decoded['error']) && is_array($decoded['error'])
            ? $decoded['error']
            : [];

        $parts = ["WhatsApp API Error (HTTP {$status}"];

        if (isset($error['code'])) {
            $parts[0] .= ', code '.$error['code'];
        }

        if (isset($error['error_subcode'])) {
            $parts[0] .= ', subcode '.$error['error_subcode'];
        }

        $parts[0] .= ')';

        if (! empty($error['message']) && is_string($error['message'])) {
            $parts[] = mb_substr($error['message'], 0, 500);
        }

        return implode(': ', $parts);
    }
}
