<?php

declare(strict_types = 1);

namespace Quidam\Test\Addon;

use DateTime;
use DateTimeImmutable;
use JsonSerializable;
use PHPUnit\Framework\TestCase;
use Quidam\Definitions\Addon\FillerInterface;
use Quidam\Definitions\Enum\Gender;
use Quidam\Definitions\Extension\PersonExtensionInterface;
use Quidam\Exception\InvalidArgumentException;
use Quidam\Quidam;
use Quidam\Test\Fixtures\Filler\FillerAddress;
use Quidam\Test\Fixtures\Filler\FillerGenderEnum;
use Quidam\Test\Fixtures\Filler\FillerGenders;
use Quidam\Test\Fixtures\Filler\FillerLoop;
use Quidam\Test\Fixtures\Filler\FillerNode;
use Quidam\Test\Fixtures\Filler\FillerOrder;
use Quidam\Test\Fixtures\Filler\FillerRow;
use Quidam\Test\Fixtures\Filler\FillerService;
use Quidam\Test\Fixtures\Filler\FillerTree;
use Quidam\Test\Fixtures\Filler\FillerUser;
use Quidam\Test\Fixtures\Filler\Nested\FillerValue;
use Quidam\Test\Fixtures\Filler\ShopFiller;
use Quidam\Test\Fixtures\FrozenClock;
use Quidam\Test\Fixtures\Suit;
use Quidam\Test\Fixtures\UnitSuit;

final class FillerTest extends TestCase
{
    private FillerInterface $filler;

    private DateTimeImmutable $now;

    protected function setUp(): void
    {
        $this->now = new DateTimeImmutable('2026-06-15 12:00:00 UTC');
        $this->filler = Quidam::create(clock: new FrozenClock($this->now))->ext(FillerInterface::class);
    }

    public function testFillsByNameAndType(): void
    {
        for ($i = 0; $i < 30; ++$i) {
            $user = $this->filler->make(FillerUser::class);

            self::assertMatchesRegularExpression('/^[0-9a-f]{8}-[0-9a-f]{4}-4/', $user->id);
            self::assertMatchesRegularExpression('/@example\.(com|org|net)$/', $user->email);
            self::assertGreaterThanOrEqual(18, $user->age);
            self::assertContains($user->suit, Suit::cases());
            self::assertContains($user->unitSuit, UnitSuit::cases());
            self::assertInstanceOf(FillerAddress::class, $user->address);
            self::assertMatchesRegularExpression('/^\d{4,5}$/', $user->address->zipCode);
            self::assertLessThanOrEqual($this->now, $user->createdAt);
            self::assertInstanceOf(DateTime::class, $user->updatedAt);
            self::assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', $user->publishedAt, 'date rule converted to string');
            self::assertGreaterThanOrEqual(1990, $user->year);
            self::assertLessThanOrEqual(1000.0, $user->balance);
            self::assertNotSame('', $user->nickname);
            self::assertIsString($user->bio);
        }
    }

    public function testPersonFieldsOfOneObjectBelongTogether(): void
    {
        for ($i = 0; $i < 30; ++$i) {
            $user = $this->filler->make(FillerUser::class);
            $names = strtolower($user->firstName . '|' . $user->lastName);

            self::assertMatchesRegularExpression('/(' . $names . ')/', $user->email);
            self::assertMatchesRegularExpression('/(' . $names . '|^[a-z])/', $user->nickname);
        }
    }

    public function testGenderGoesIntoStringsAndEnums(): void
    {
        for ($i = 0; $i < 30; ++$i) {
            $genders = $this->filler->make(FillerGenders::class);

            self::assertContains($genders->gender, ['male', 'female']);
            self::assertSame($genders->gender, $genders->sex->value, 'own enum with the same values, one person per object');
        }

        $gender = Quidam::create()->ext(FillerInterface::class)->make(FillerGenderEnum::class)->gender;
        self::assertInstanceOf(Gender::class, $gender);
    }

    public function testDefaultsAreKeptUnlessNameRuleMatches(): void
    {
        $user = $this->filler->make(FillerUser::class);

        self::assertSame([], $user->tags);
        self::assertSame('user', $user->role);
        self::assertSame('default', $user->untouched);
        self::assertNull($user->billingAddress, 'no name rule - default kept');
        self::assertInstanceOf(DateTimeImmutable::class, $user->deletedAt, '"At" name rule wins over default');
    }

    public function testOverrides(): void
    {
        $calls = 0;
        $email = static function () use (&$calls): string {
            return 'user' . ++$calls . '@example.com';
        };
        $users = array_map(fn (): FillerUser => $this->filler->make(FillerUser::class, [
            'role' => 'admin',
            'email' => $email,
            'nickname' => 'nick',
        ]), range(1, 3));

        self::assertSame(['admin', 'admin', 'admin'], array_column($users, 'role'));
        self::assertSame(['user1@example.com', 'user2@example.com', 'user3@example.com'], array_column($users, 'email'));
        self::assertSame('nick', $users[0]->nickname);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Unknown override "emial"');
        $this->filler->make(FillerUser::class, ['emial' => 'x']);
    }

    public function testRecursionStopsAtMaxDepth(): void
    {
        $node = $this->filler->make(FillerNode::class);
        $depth = 0;

        while ($node->parent !== null) {
            $node = $node->parent;
            ++$depth;
        }

        self::assertSame(3, $depth);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('FillerLoop::__construct() parameter $next');
        $this->filler->make(FillerLoop::class);
    }

    public function testInterfacesAreNotGuessed(): void
    {
        $clock = new FrozenClock($this->now);
        $service = $this->filler->make(FillerService::class, ['clock' => $clock]);

        self::assertNull($service->optionalClock);
        self::assertSame($clock, $service->clock);
        self::assertNull($service->counter);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('parameter $clock of type Psr\Clock\ClockInterface - pass it in $overrides');
        $this->filler->make(FillerService::class);
    }

    public function testTypedLists(): void
    {
        for ($i = 0; $i < 30; ++$i) {
            $order = $this->filler->make(FillerOrder::class);

            foreach ([$order->items, $order->promoted, $order->short, $order->property, $order->imported, $order->suits, $order->numbers, $order->dates] as $list) {
                self::assertGreaterThanOrEqual(1, count($list));
                self::assertLessThanOrEqual(3, count($list));
            }

            self::assertSame([FillerAddress::class], self::types([...$order->items, ...$order->promoted, ...$order->short, ...$order->property]));
            self::assertSame([FillerValue::class], self::types($order->imported));
            self::assertSame([Suit::class], self::types($order->suits));
            self::assertSame(['int'], self::types($order->numbers));
            self::assertSame([DateTimeImmutable::class], self::types($order->dates));
        }
    }

    public function testListTypesAreResolvedThroughGroupImports(): void
    {
        $file = tempnam(sys_get_temp_dir(), 'quidam');
        self::assertIsString($file);

        try {
            file_put_contents($file, <<<'PHP'
                <?php
                namespace Quidam\Test\Generated;
                use Quidam\Test\Fixtures\Filler\{FillerAddress, Nested\FillerValue as Value};
                final class GroupImports { /** @var list<FillerAddress> */ public array $a; /** @var Value[] */ public array $b; }
                PHP);
            $before = get_declared_classes();
            require $file;
            [$class] = array_values(array_diff(get_declared_classes(), $before));
            $lists = get_object_vars($this->filler->make($class));

            self::assertIsArray($lists['a']);
            self::assertIsArray($lists['b']);
            self::assertSame([FillerAddress::class], self::types($lists['a']));
            self::assertSame([FillerValue::class], self::types($lists['b']));
        } finally {
            unlink($file);
        }
    }

    public function testListsWhichCannotBeFilledStayEmpty(): void
    {
        $order = $this->filler->make(FillerOrder::class);

        self::assertSame([], $order->untyped);
        self::assertSame([], $order->clocks, 'interface');
        self::assertSame([], $order->services, 'elements need an override');
        self::assertSame([], $order->map, 'string keys');
        self::assertSame([], $order->defaults, 'default value kept');
        self::assertSame([], $this->filler->make(FillerOrder::class, ['items' => []])->items);
    }

    public function testListsOfTheSameClassStopAtMaxDepth(): void
    {
        $node = $this->filler->make(FillerTree::class);

        for ($depth = 0; $node->children !== []; ++$depth) {
            $node = $node->children[0];
        }

        self::assertSame(3, $depth);
    }

    public function testIntIdsCountObjectsOfEachClass(): void
    {
        $generator = Quidam::create();
        $filler = $generator->ext(FillerInterface::class);
        $ids = array_map(static fn (): int => $filler->make(FillerRow::class)->id, range(1, 5));

        self::assertSame([1, 2, 3, 4, 5], $ids);
        self::assertSame(1, $filler->make(FillerTree::class)->id, 'own counter of every class');
        self::assertSame(6, $generator->fork('rows.6')->ext(FillerInterface::class)->make(FillerRow::class)->id, 'shared with forks');
        self::assertSame(99, $filler->make(FillerRow::class, ['id' => 99])->id);
        self::assertNull($filler->make(FillerRow::class)->parentId, 'default kept');
    }

    public function testNotInstantiable(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->filler->make(JsonSerializable::class);
    }

    public function testNullChance(): void
    {
        $always = $this->filler->withNullChance(100);
        $user = $always->make(FillerUser::class);

        self::assertNull($user->bio);
        self::assertNull($user->deletedAt);
        self::assertNotNull($this->filler->make(FillerUser::class)->bio, 'original filler unchanged');

        $this->expectException(InvalidArgumentException::class);
        $this->filler->withNullChance(1.5);
    }

    public function testWithNullChanceDoesNotConsumeRandomness(): void
    {
        $dummy = Quidam::create(seed: 5);
        $dummy->ext(FillerInterface::class)->withNullChance(30);

        self::assertSame(Quidam::create(seed: 5)->ext(PersonExtensionInterface::class)->name(), $dummy->ext(PersonExtensionInterface::class)->name());
    }

    public function testArray(): void
    {
        $payload = $this->filler->array(['id', 'first_name', 'Last-Name', 'emailAddress', 'createdAt', 'isActive', 'price', 'whatever'], ['price' => 9.99]);

        self::assertIsString($payload['id']);
        self::assertIsString($payload['first_name']);
        self::assertIsString($payload['Last-Name']);
        self::assertIsString($payload['emailAddress']);
        self::assertMatchesRegularExpression('/^[0-9a-f-]{36}$/', $payload['id']);
        self::assertMatchesRegularExpression('/(' . strtolower($payload['first_name'] . '|' . $payload['Last-Name']) . ')/', $payload['emailAddress'], 'one profile per array');
        self::assertInstanceOf(DateTimeImmutable::class, $payload['createdAt']);
        self::assertIsBool($payload['isActive']);
        self::assertSame(9.99, $payload['price']);
        self::assertIsString($payload['whatever']);

        $this->expectException(InvalidArgumentException::class);
        $this->filler->array(['id'], ['name' => 'x']);
    }

    public function testSeedGivesSameObjects(): void
    {
        $clock = new FrozenClock($this->now);

        self::assertEquals(
            Quidam::create(seed: 9, clock: $clock)->ext(FillerInterface::class)->make(FillerUser::class),
            Quidam::create(seed: 9, clock: $clock)->ext(FillerInterface::class)->make(FillerUser::class),
        );
    }

    public function testOwnRules(): void
    {
        $code = Quidam::create()->ext(ShopFiller::class)->array(['productCode'])['productCode'];

        self::assertIsString($code);
        self::assertMatchesRegularExpression('/^[A-Z0-9-]{6,10}$/', $code);
    }

    public function testAddressPartsAndPhoneComeFromOneProfile(): void
    {
        for ($i = 0; $i < 20; ++$i) {
            [$address, $city, $postcode, $region, $phone, $email, $userName] = array_values(
                $this->filler->array(['address', 'city', 'postcode', 'region', 'phone', 'email', 'username']),
            );
            self::assertIsString($address);
            self::assertIsString($city);
            self::assertIsString($postcode);
            self::assertIsString($phone);
            self::assertIsString($email);
            self::assertIsString($userName);

            self::assertStringEndsWith(', ' . $postcode . ' ' . $city, $address, 'address line of the same place');
            self::assertContains($region, ['Northern Region', 'Southern Region', 'Eastern Region', 'Western Region', 'Central Region', 'Capital District', 'Coastal Region', 'Highlands']);
            self::assertMatchesRegularExpression('/^0[1-9][\d ]{9,11}$/', $phone);
            self::assertStringStartsWith($userName . '@', $email);
        }
    }

    /**
     * @param array<mixed> $values
     * @return list<string>
     */
    private static function types(array $values): array
    {
        return array_values(array_unique(array_map(get_debug_type(...), $values)));
    }
}
