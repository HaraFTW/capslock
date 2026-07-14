<?php

namespace App\Tests\Support;

use Psr\Log\AbstractLogger;

final class RecordingLogger extends AbstractLogger
{
    /** @var array<int, array{message: string, context: array<string, mixed>}> */
    public array $messages = [];

    public function log($level, string|\Stringable $message, array $context = []): void
    {
        $this->messages[] = [
            'message' => (string) $message,
            'context' => $context,
        ];
    }
}
