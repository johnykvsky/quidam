<?php

declare(strict_types = 1);

namespace Quidam\Test\Fixtures\Filler;

use Psr\Clock\ClockInterface;
use Quidam\Test\Fixtures\Filler\Nested\FillerValue as Value;
use Quidam\Test\Fixtures\Suit;

final class FillerOrder
{
    /** @var array<int, FillerAddress> */
    public array $property;

    /**
     * @param list<FillerAddress> $items
     * @param FillerAddress[] $short
     * @param non-empty-list<Value> $imported
     * @param list<Suit> $suits
     * @param list<int> $numbers
     * @param list<\DateTimeImmutable> $dates
     * @param array<mixed> $untyped
     * @param list<ClockInterface> $clocks
     * @param list<FillerService> $services
     * @param array<string, FillerAddress> $map
     * @param list<FillerAddress> $defaults
     */
    public function __construct(
        public array $items,
        /** @var list<FillerAddress> */
        public array $promoted,
        public array $short,
        public array $imported,
        public array $suits,
        public array $numbers,
        public array $dates,
        public array $untyped,
        public array $clocks,
        public array $services,
        public array $map,
        public array $defaults = [],
    ) {
    }
}
