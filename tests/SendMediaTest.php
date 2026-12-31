<?php

declare(strict_types=1);

namespace WaAPI\WaAPISdk\Tests;

use PHPUnit\Framework\TestCase;

/**
 * The order of sendMedia()'s parameters is part of what this package promises:
 * a call without argument names relies on it. A flag that moves still sends a
 * request that looks complete, only with a different option in it.
 */
class SendMediaTest extends TestCase
{
    use FakesTheApi;

    /** The flags after replyToMessageId, in the order of the signature. A new one goes to the end. */
    private const FLAGS = [
        'previewLink',
        'asSticker',
        'asVoice',
        'asDocument',
        'firedandforget',
        'asGif',
        'asVideoNote',
        'asViewOnce',
        'asHd',
    ];

    public function test_every_flag_keeps_its_position(): void
    {
        foreach (self::FLAGS as $position => $flag) {
            $sdk = $this->fakeAction();
            $flags = array_fill(0, $position, null);
            $flags[] = true;

            $sdk->sendMedia(1, 'chatId-value', 'mediaUrl-value', null, null, null, null, ...$flags);

            $this->assertActionCalled('send-media', []);
            $this->assertSame(
                ['chatId' => 'chatId-value', 'mediaUrl' => 'mediaUrl-value', $flag => '1'],
                $this->sentPayload(),
                "A call by position sent something other than {$flag}."
            );
        }
    }

    public function test_an_option_can_be_set_by_name(): void
    {
        $sdk = $this->fakeAction();

        $sdk->sendMedia(1, 'chatId-value', mediaUrl: 'mediaUrl-value', asVideoNote: true);

        $this->assertSame(
            ['chatId' => 'chatId-value', 'mediaUrl' => 'mediaUrl-value', 'asVideoNote' => '1'],
            $this->sentPayload()
        );
    }
}
