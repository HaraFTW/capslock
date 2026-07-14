<?php

namespace App\Tests\Support;

use App\EventLoader;
use App\EventSourceInterface;
use ReflectionMethod;

final class TestableEventLoader extends EventLoader
{
    public function runForRounds(int $rounds): void
    {
        $reflection = new ReflectionMethod(EventLoader::class, 'loadFromSource');
        $reflection->setAccessible(true);

        $sources = $this->sources();

        for ($round = 0; $round < $rounds; $round++) {
            foreach ($sources as $source) {
                $reflection->invoke($this, $source);
            }
        }
    }

    /**
     * @return EventSourceInterface[]
     */
    private function sources(): array
    {
        $property = new \ReflectionProperty(EventLoader::class, 'sources');
        $property->setAccessible(true);

        /** @var EventSourceInterface[] $sources */
        $sources = $property->getValue($this);

        return $sources;
    }
}
