<?php

declare(strict_types = 1);

namespace Quidam\Test\Fixtures\Filler;

final class FillerRow
{
    public function __construct(
        public int $id,
        public ?int $parentId = null,
    ) {
    }
}
