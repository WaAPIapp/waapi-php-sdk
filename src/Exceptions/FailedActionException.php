<?php

namespace WaAPI\WaAPISdk\Exceptions;

use Exception;

class FailedActionException extends Exception
{
    /**
     * The class of the error the action failed with, as the API names it in `data.errorClass`.
     *
     * @var string|null
     */
    protected $errorClass = null;

    /**
     * The instance refused the action: `data.status` is "error". The message is the API's
     * message plus its explanation in parentheses, as it always was.
     *
     * @param  array<string, mixed>  $data  the response's `data`
     */
    public static function refused(array $data): self
    {
        $reason = $data['message'] ?? 'The instance did not carry the action out.';
        $explanation = isset($data['explanation']) ? ' ('.$data['explanation'].')' : '';

        $exception = new self($reason.$explanation);
        $errorClass = $data['errorClass'] ?? null;
        $exception->errorClass = is_string($errorClass) && $errorClass !== '' ? $errorClass : null;

        return $exception;
    }

    /**
     * The class of the error behind the refusal, or null when the action was refused without
     * one (invalid input, no permission for a group) or the failure did not come from an
     * action's answer at all.
     *
     * `TypeError`, `ReferenceError` and `ActionError` are internal errors: the provider is
     * notified. `ServerStatusCodeError` means the
     * messaging platform rejected the action. `RequestRefused` means the instance turned the
     * request down, and the message says why. Other values can appear.
     */
    public function getErrorClass(): ?string
    {
        return $this->errorClass;
    }
}
