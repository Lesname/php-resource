<?php

declare(strict_types=1);

namespace LesResource\Repository\Dbal\Applier;

use NoDiscard;
use LesDatabase\Query\Builder\Applier\Applier;

/**
 * @psalm-mutable
 */
interface ResourceApplier extends Applier
{
    /**
     * @psalm-mutation-free
     */
    #[NoDiscard]
    public function getTableName(): string;

    /**
     * @psalm-mutation-free
     */
    #[NoDiscard]
    public function getTableAlias(): string;
}
