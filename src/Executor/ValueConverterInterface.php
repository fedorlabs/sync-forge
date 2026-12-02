<?php

declare(strict_types=1);

namespace SyncForge\Executor;

/**
 * Converts PHP values to the form written to a column of a given DBAL type.
 */
interface ValueConverterInterface
{
    /**
     * Objects, arrays and date-times are converted through the column type; scalars and null are
     * returned as they are, so a value that already is in database form is not converted twice.
     */
    public function toDatabaseValue(mixed $value, ?string $dbalType): mixed;

    /**
     * Whether a DBAL type with this name is registered.
     */
    public function hasType(string $dbalType): bool;
}
