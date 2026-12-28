<?php

declare(strict_types = 1);

namespace Quidam\Test\Fixtures\Filler\Nested;

final class FillerValue
{
    public function __construct(
        public string $label,
    ) {
    }
}
