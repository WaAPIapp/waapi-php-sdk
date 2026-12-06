<?php

namespace WaAPI\WaAPISdk\Tests;

use PHPUnit\Framework\TestCase;
use WaAPI\WaAPISdk\Exceptions\FailedActionException;

/**
 * The API answers with two status fields: the top-level `status` says the
 * request reached the instance, `data.status` says the instance carried the
 * action out -- and the inner one is authoritative. A malformed chatId comes
 * back as HTTP 200, status success, data.status error, with nothing sent.
 */
class InnerStatusTest extends TestCase
{
    use FakesTheApi;

    public function test_an_inner_status_error_is_a_failed_action_not_a_sent_message(): void
    {
        $sdk = $this->fakeRefusedAction('incorrect chatId format.', '"bogus" is missing a domain, expected <id>@c.us.');

        $this->expectException(FailedActionException::class);
        $this->expectExceptionMessage('incorrect chatId format.');

        $sdk->executeInstanceAction(1, 'send-message', ['chatId' => 'bogus', 'message' => 'x']);
    }

    /**
     * `errorClass` tells an internal error (TypeError, ReferenceError, ActionError -- the
     * provider is notified, retrying the same call will not help) apart from the messaging
     * platform rejecting the action (ServerStatusCodeError). The message stays as it was.
     */
    public function test_a_refusal_carries_the_class_of_the_error_behind_it(): void
    {
        $sdk = $this->fakeRefusedAction(
            'failed to update group',
            'The action failed because of an internal error. We have been notified and are looking into it.',
            ['errorClass' => 'TypeError'],
        );

        try {
            $sdk->executeInstanceAction(1, 'update-group-info', ['chatId' => '120363000000000001@g.us', 'subject' => 'x']);
            $this->fail('A refused action must throw.');
        } catch (FailedActionException $e) {
            $this->assertSame('TypeError', $e->getErrorClass());
            $this->assertSame(
                'failed to update group (The action failed because of an internal error. We have been notified and are looking into it.)',
                $e->getMessage(),
            );
        }
    }

    public function test_a_refusal_without_an_error_has_no_error_class(): void
    {
        // Invalid input or a missing permission: refused before anything failed.
        foreach ([[], ['errorClass' => null], ['errorClass' => 42], ['errorClass' => '']] as $extra) {
            $sdk = $this->fakeRefusedAction('no permission for this group', null, $extra);

            try {
                $sdk->executeInstanceAction(1, 'update-group-settings', ['chatId' => '120363000000000001@g.us']);
                $this->fail('A refused action must throw.');
            } catch (FailedActionException $e) {
                $this->assertNull($e->getErrorClass(), json_encode($extra));
                $this->assertSame('no permission for this group', $e->getMessage());
            }
        }
    }

    public function test_a_failed_action_raised_elsewhere_has_no_error_class(): void
    {
        $this->assertNull((new FailedActionException('{"status":"error"}'))->getErrorClass());
    }

    public function test_a_carried_out_action_with_inner_status_success_is_returned(): void
    {
        $sdk = $this->fakeAction(['status' => 'success', 'instanceId' => '1', 'data' => ['_data' => ['id' => ['_serialized' => 'true_x_y']]]]);

        $result = $sdk->executeInstanceAction(1, 'send-message', ['chatId' => '4915112345678@c.us', 'message' => 'hi']);

        $this->assertNotNull($result);
    }

    public function test_a_list_payload_without_inner_status_is_not_a_refusal(): void
    {
        // Several actions return a list in `data`, which carries no status.
        $sdk = $this->fakeAction(['data' => [['id' => 1], ['id' => 2]]]);

        $result = $sdk->executeInstanceAction(1, 'get-chats', []);

        $this->assertNotNull($result);
    }
}
