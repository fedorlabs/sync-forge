<?php

declare(strict_types=1);

namespace SyncForge\Tests\Unit\Executor;

use DateTime;
use DateTimeImmutable;
use Doctrine\DBAL\DriverManager;
use PHPUnit\Framework\TestCase;
use SyncForge\Bridge\DoctrineDbal\DbalValueConverter;
use SyncForge\Tests\Support\Money;
use SyncForge\Tests\Support\MoneyType;
use SyncForge\Tests\Support\StockStatus;

final class DbalValueConverterTest extends TestCase
{
    private DbalValueConverter $converter;

    protected function setUp(): void
    {
        MoneyType::register();
        $this->converter = new DbalValueConverter(DriverManager::getConnection(['driver' => 'pdo_sqlite', 'memory' => true]));
    }

    public function testScalarsAndNullAreWrittenAsTheyAre(): void
    {

        self::assertSame('{"a":1}', $this->converter->toDatabaseValue('{"a":1}', 'json'));
        self::assertSame(5, $this->converter->toDatabaseValue(5, MoneyType::NAME));
        self::assertNull($this->converter->toDatabaseValue(null, 'json'));
    }

    public function testArrayIsConvertedThroughJsonType(): void
    {
        self::assertSame('{"a":1}', $this->converter->toDatabaseValue(['a' => 1], 'json'));
    }

    public function testObjectIsConvertedThroughCustomType(): void
    {
        self::assertSame(1050, $this->converter->toDatabaseValue(new Money(1050), MoneyType::NAME));
    }

    public function testBackedEnumIsWrittenAsItsValue(): void
    {
        self::assertSame('sold_out', $this->converter->toDatabaseValue(StockStatus::SoldOut, null));
    }

    public function testObjectWithoutKnownTypeIsLeftUntouched(): void
    {
        $money = new Money(1);

        self::assertSame($money, $this->converter->toDatabaseValue($money, null));
        self::assertSame($money, $this->converter->toDatabaseValue($money, 'unknown_type'));
    }

    public function testMutableAndImmutableDateTimesMatchTheClassTheColumnTypeAccepts(): void
    {
        $mutable = new DateTime('2024-06-01 13:45:00');
        $immutable = new DateTimeImmutable('2024-06-01 13:45:00');

        foreach (['datetime_immutable', 'datetimetz_immutable', 'date_immutable', 'time_immutable', 'datetime', 'datetimetz', 'date', 'time'] as $type) {
            self::assertSame(
                $this->converter->toDatabaseValue($immutable, $type),
                $this->converter->toDatabaseValue($mutable, $type),
                $type,
            );
        }

        self::assertSame('2024-06-01 13:45:00', $this->converter->toDatabaseValue($mutable, 'datetime_immutable'));
        self::assertSame('2024-06-01 13:45:00', $this->converter->toDatabaseValue($immutable, 'datetime'));
    }

    public function testDateTimeUsesDateTypeOfTheColumn(): void
    {
        $date = new DateTimeImmutable('2024-06-01 13:45:00');

        self::assertSame('2024-06-01', $this->converter->toDatabaseValue($date, 'date_immutable'));
        self::assertSame('2024-06-01 13:45:00', $this->converter->toDatabaseValue($date, 'string'));
    }
}
