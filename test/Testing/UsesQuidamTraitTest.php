<?php

declare(strict_types = 1);

namespace Quidam\Test\Testing;

use PHPUnit\Framework\TestCase;
use Quidam\Exception\InvalidArgumentException;
use Quidam\Quidam;
use Quidam\Testing\UsesQuidamTrait;
use RuntimeException;
use Throwable;

final class UsesQuidamTraitTest extends TestCase
{
    use UsesQuidamTrait;

    /** @var list<string> */
    private array $messages = [];

    private string|false $environment;

    protected function setUp(): void
    {
        $this->environment = getenv('QUIDAM_SEED');
        putenv('QUIDAM_SEED');
    }

    protected function tearDown(): void
    {
        putenv($this->environment === false ? 'QUIDAM_SEED' : 'QUIDAM_SEED=' . $this->environment);
    }

    public function testOneGeneratorPerTest(): void
    {
        self::assertSame($this->quidam(), $this->quidam());
        self::assertSame(Quidam::create($this->quidamSeed())->person()->name(), $this->quidam()->person()->name());
    }

    public function testSeedFromEnvironment(): void
    {
        putenv('QUIDAM_SEED=42');

        self::assertSame(Quidam::create(42)->person()->name(), $this->quidam()->person()->name());
    }

    public function testInvalidSeed(): void
    {
        putenv('QUIDAM_SEED=abc');

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('QUIDAM_SEED must be an integer, "abc" given');
        $this->quidam();
    }

    public function testFailurePrintsSeed(): void
    {
        $failure = new RuntimeException('failed');

        self::assertSame($failure, $this->thrownAfter($failure));
        self::assertSame([], $this->messages, 'generator not used');

        putenv('QUIDAM_SEED=42');
        $this->quidam();

        self::assertSame($failure, $this->thrownAfter($failure));
        self::assertSame(['testFailurePrintsSeed failed with Quidam seed 42 - rerun with QUIDAM_SEED=42'], $this->messages);
    }

    protected function reportQuidamSeed(string $message): void
    {
        $this->messages[] = $message;
    }

    private function thrownAfter(Throwable $failure): Throwable
    {
        try {
            $this->onNotSuccessfulTest($failure);
        } catch (Throwable $thrown) {
            return $thrown;
        }
    }
}
