<?php

declare(strict_types = 1);

namespace Quidam\Testing;

use PHPUnit\Framework\IncompleteTest;
use PHPUnit\Framework\SkippedTest;
use Quidam\Exception\InvalidArgumentException;
use Quidam\Quidam;
use Throwable;

/**
 * Quidam in PHPUnit tests: new random data on every run, and a failed test prints the seed which repeats it.
 *
 *   final class ImportTest extends TestCase
 *   {
 *       use UsesQuidamTrait;
 *
 *       public function testImport(): void
 *       {
 *           $email = $this->quidam()->internet()->email();
 *       }
 *   }
 *
 *   testImport failed with Quidam seed 4127843901 - rerun with QUIDAM_SEED=4127843901
 *
 * Every test has its own generator. Override createQuidam() to use a frozen clock, a language pack or own definitions.
 *
 * @phpstan-require-extends \PHPUnit\Framework\TestCase
 */
trait UsesQuidamTrait
{
    private ?Quidam $quidam = null;

    private ?int $quidamSeed = null;

    /**
     * Generator of this test, created on first call
     */
    protected function quidam(): Quidam
    {
        return $this->quidam ??= $this->createQuidam($this->quidamSeed());
    }

    /**
     * Override for a frozen clock, language pack... - pass the seed on, otherwise failures can't be repeated
     */
    protected function createQuidam(int $seed): Quidam
    {
        return Quidam::create($seed);
    }

    /**
     * Seed of this test - QUIDAM_SEED environment variable, or a random one
     */
    protected function quidamSeed(): int
    {
        if ($this->quidamSeed !== null) {
            return $this->quidamSeed;
        }

        $seed = getenv('QUIDAM_SEED');

        if ($seed === false || $seed === '') {
            return $this->quidamSeed = random_int(1, PHP_INT_MAX);
        }

        $value = filter_var($seed, FILTER_VALIDATE_INT);

        if ($value === false) {
            throw new InvalidArgumentException(sprintf('QUIDAM_SEED must be an integer, "%s" given', $seed));
        }

        return $this->quidamSeed = $value;
    }

    /**
     * Prints the seed message of a failed test - to STDERR
     */
    protected function reportQuidamSeed(string $message): void
    {
        fwrite(STDERR, "\n" . $message . "\n");
    }

    protected function onNotSuccessfulTest(Throwable $t): never
    {
        // tests which didn't use the generator, or were skipped, have nothing to repeat
        if ($this->quidam !== null && !$t instanceof SkippedTest && !$t instanceof IncompleteTest) {
            $this->reportQuidamSeed(sprintf('%s failed with Quidam seed %d - rerun with QUIDAM_SEED=%2$d', $this->nameWithDataSet(), $this->quidamSeed()));
        }

        parent::onNotSuccessfulTest($t);
    }
}
