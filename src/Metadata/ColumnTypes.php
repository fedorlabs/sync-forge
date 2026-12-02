<?php

declare(strict_types=1);

namespace SyncForge\Metadata;

/**
 * Names of the DBAL column types the library treats specially. Plain strings, so that the core
 * does not depend on the DBAL type constants (the mutable date type constants are deprecated).
 */
final class ColumnTypes
{
    public const BOOLEAN = 'boolean';
    public const INTEGER = 'integer';
    public const SMALLINT = 'smallint';
    public const BIGINT = 'bigint';
    public const JSON = 'json';

    public const DATE = 'date';
    public const DATE_IMMUTABLE = 'date_immutable';
    public const TIME = 'time';
    public const TIME_IMMUTABLE = 'time_immutable';
    public const DATETIME = 'datetime';
    public const DATETIME_IMMUTABLE = 'datetime_immutable';
    public const DATETIMETZ = 'datetimetz';
    public const DATETIMETZ_IMMUTABLE = 'datetimetz_immutable';

    public const DATE_TIME_TYPES = [
        self::DATE,
        self::DATE_IMMUTABLE,
        self::TIME,
        self::TIME_IMMUTABLE,
        self::DATETIME,
        self::DATETIME_IMMUTABLE,
        self::DATETIMETZ,
        self::DATETIMETZ_IMMUTABLE,
    ];

    public static function isDate(?string $type): bool
    {
        return $type === self::DATE || $type === self::DATE_IMMUTABLE;
    }

    public static function isTimezoneAware(?string $type): bool
    {
        return $type === self::DATETIMETZ || $type === self::DATETIMETZ_IMMUTABLE;
    }

    public static function isBuiltInDateTime(?string $type): bool
    {
        return $type !== null && in_array($type, self::DATE_TIME_TYPES, true);
    }
}
