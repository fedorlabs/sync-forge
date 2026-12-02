<?php

declare(strict_types=1);

namespace SyncForge\Bridge\DoctrineDbal;

use BackedEnum;
use DateTime;
use DateTimeImmutable;
use DateTimeInterface;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception;
use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Types\Type;
use Doctrine\DBAL\Types\TypeProvider;
use ReflectionClass;
use SyncForge\Executor\ValueConverterInterface;
use SyncForge\Metadata\ColumnTypes;

/**
 * Converts values the way Doctrine ORM does: through the DBAL type of the column, without shifting dates
 * to another timezone. Types are resolved through the type provider of the connection (DBAL 4.6+), or
 * through the static type registry on older DBAL versions.
 */
final class DbalValueConverter implements ValueConverterInterface
{
    private readonly AbstractPlatform $platform;

    private readonly ?TypeProvider $provider;

    /**
     * @throws Exception
     */
    public function __construct(Connection $connection)
    {
        $this->platform = $connection->getDatabasePlatform();

        $configuration = $connection->getConfiguration();
        $this->provider = (new ReflectionClass($configuration))->hasMethod('getTypeProvider')
            ? $configuration->getTypeProvider()
            : null;
    }

    public function toDatabaseValue(mixed $value, ?string $dbalType): mixed
    {
        if ($value instanceof BackedEnum) {
            return $value->value;
        }

        if ($value instanceof DateTimeInterface) {
            $typeName = $this->dateTimeTypeName($dbalType);

            return $this->type($typeName)?->convertToDatabaseValue($this->matchDateTimeClass($value, $typeName), $this->platform);
        }

        if ((is_object($value) || is_array($value)) && $dbalType !== null) {
            $type = $this->type($dbalType);

            return $type !== null ? $type->convertToDatabaseValue($value, $this->platform) : $value;
        }

        return $value;
    }

    public function hasType(string $dbalType): bool
    {
        return $this->type($dbalType) !== null;
    }

    private function type(string $name): ?Type
    {
        if ($this->provider !== null) {
            return $this->provider->has($name) ? $this->provider->get($name) : null;
        }

        return $this->legacyType($name);
    }

    /**
     * DBAL before 4.6 has only the static type registry.
     */
    private function legacyType(string $name): ?Type
    {
        return Type::hasType($name) ? Type::getType($name) : null;
    }

    /**
     * DBAL 4 date types accept only their own class: immutable types require DateTimeImmutable and mutable
     * types require DateTime. Built-in types get the matching class; custom types receive the value untouched.
     */
    private function matchDateTimeClass(DateTimeInterface $value, string $typeName): DateTimeInterface
    {
        if (!ColumnTypes::isBuiltInDateTime($typeName)) {
            return $value;
        }

        return str_ends_with($typeName, '_immutable')
            ? DateTimeImmutable::createFromInterface($value)
            : DateTime::createFromInterface($value);
    }

    private function dateTimeTypeName(?string $dbalType): string
    {
        if ($dbalType === null || !$this->hasType($dbalType)) {
            return ColumnTypes::DATETIME_IMMUTABLE;
        }

        if (ColumnTypes::isBuiltInDateTime($dbalType)) {
            return $dbalType;
        }

        // A custom type (not one of the built-in DBAL types) owns the conversion of its own values.
        return in_array($dbalType, (new ReflectionClass(\Doctrine\DBAL\Types\Types::class))->getConstants(), true)
            ? ColumnTypes::DATETIME_IMMUTABLE
            : $dbalType;
    }
}
