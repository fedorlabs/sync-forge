<?php

declare(strict_types=1);

namespace SyncForge\Diff;

use SyncForge\Executor\ValueConverterInterface;
use SyncForge\Metadata\EntityMetadata;

final class DiffContext
{
    /**
     * @param list<string> $keyFields
     */
    public function __construct(
        public readonly EntityMetadata $metadata,
        public readonly array $keyFields,
        public readonly ?ValueConverterInterface $valueConverter = null,
    ) {
    }
}
