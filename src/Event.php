<?php

namespace App;

final class Event
{
    public function __construct(
        public readonly int $id,
        public readonly array $payload = [],
    ) {
    }
}
