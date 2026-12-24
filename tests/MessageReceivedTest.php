<?php

namespace Junandia\Larawaba\Tests;

use Junandia\Larawaba\Events\MessageReceived;

class MessageReceivedTest extends TestCase
{
    public function test_from_is_sender_not_business_number(): void
    {
        $event = new MessageReceived($this->messagePayload());

        $this->assertSame('628123456789', $event->from);
        $this->assertSame('Halo!', $event->message);
        $this->assertSame('text', $event->type);
        $this->assertSame('wamid.HBgLNjI4MTIzNDU2Nzg5', $event->messageId);
    }

    public function test_incomplete_payload_does_not_error(): void
    {
        foreach ([[], ['entry' => []], ['entry' => [['changes' => []]]], ['entry' => 'rusak']] as $payload) {
            $event = new MessageReceived($payload);

            $this->assertSame('', $event->from);
            $this->assertSame('', $event->message);
            $this->assertSame('', $event->type);
            $this->assertSame('', $event->messageId);
        }
    }

    public function test_non_text_message_has_empty_message_body(): void
    {
        $payload = $this->messagePayload();
        $payload['entry'][0]['changes'][0]['value']['messages'][0] = [
            'from' => '628123456789',
            'id' => 'wamid.img',
            'type' => 'image',
            'image' => ['id' => 'media-id', 'mime_type' => 'image/jpeg'],
        ];

        $event = new MessageReceived($payload);

        $this->assertSame('image', $event->type);
        $this->assertSame('', $event->message);
        $this->assertSame('628123456789', $event->from);
    }

    public function test_extract_messages_scans_all_entries_and_changes(): void
    {
        $payload = $this->messagePayload('628111111111', 'satu');
        $second = $this->messagePayload('628222222222', 'dua');
        $payload['entry'][] = $second['entry'][0];

        $messages = MessageReceived::extractMessages($payload);

        $this->assertCount(2, $messages);
        $this->assertSame('628111111111', $messages[0]['from']);
        $this->assertSame('628222222222', $messages[1]['from']);
    }
}
