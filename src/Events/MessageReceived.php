<?php

namespace Junandia\Larawaba\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class MessageReceived
{
    use Dispatchable, SerializesModels;

    /**
     * Data payload lengkap dari WhatsApp
     *
     * @var array<string, mixed>
     */
    public array $payload;

    /**
     * Nomor pengirim pesan (messages[].from), bukan nomor bisnis sendiri.
     */
    public string $from;

    /**
     * Isi pesan teks; string kosong untuk tipe pesan non-teks.
     */
    public string $message;

    /**
     * Tipe pesan dari Meta, mis. "text", "image", "audio", "location".
     */
    public string $type;

    /**
     * ID pesan dari Meta (messages[].id, format "wamid....").
     */
    public string $messageId;

    /**
     * @param  array<string, mixed>  $payload  Payload webhook lengkap.
     * @param  array<string, mixed>|null  $message  Satu pesan spesifik dari payload;
     *                                               bila null, pesan pertama yang ditemukan dipakai.
     */
    public function __construct(array $payload, ?array $message = null)
    {
        $this->payload = $payload;

        $message ??= self::firstMessage($payload) ?? [];

        $this->from = is_string($message['from'] ?? null) ? $message['from'] : '';
        $this->type = is_string($message['type'] ?? null) ? $message['type'] : '';
        $this->messageId = is_string($message['id'] ?? null) ? $message['id'] : '';
        $this->message = is_string($message['text']['body'] ?? null) ? $message['text']['body'] : '';
    }

    /**
     * Semua pesan dari seluruh entry/changes dalam payload.
     * Payload status (delivery/read) tidak menghasilkan pesan.
     *
     * @param  array<string, mixed>  $payload
     * @return array<int, array<string, mixed>>
     */
    public static function extractMessages(array $payload): array
    {
        $messages = [];

        foreach ((array) ($payload['entry'] ?? []) as $entry) {
            foreach ((array) ($entry['changes'] ?? []) as $change) {
                foreach ((array) ($change['value']['messages'] ?? []) as $message) {
                    if (is_array($message)) {
                        $messages[] = $message;
                    }
                }
            }
        }

        return $messages;
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>|null
     */
    protected static function firstMessage(array $payload): ?array
    {
        return self::extractMessages($payload)[0] ?? null;
    }
}
