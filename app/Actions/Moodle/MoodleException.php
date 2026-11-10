<?php

namespace App\Actions\Moodle;

use RuntimeException;

/**
 * Moodle could not be read: missing configuration, connection failure after the
 * allowed attempts, or an error returned by the web service. The message is in
 * Spanish because it is shown to the reviewer.
 */
class MoodleException extends RuntimeException
{
    public function __construct(string $message, public readonly int $attempts = 0, public readonly ?string $errorCode = null)
    {
        parent::__construct($message);
    }
}
