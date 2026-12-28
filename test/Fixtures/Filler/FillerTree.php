<?php

declare(strict_types = 1);

namespace Quidam\Test\Fixtures\Filler;

final class FillerTree
{
    /** @param list<self> $children */
    public function __construct(
        public int $id,
        public array $children,
    ) {
    }
}
