<?php

declare(strict_types=1);

namespace LesResource\Repository\Dbal\Applier;

use Override;
use NoDiscard;
use Doctrine\DBAL\Query\QueryBuilder;
use LesDatabase\Query\Builder\Applier\SelectApplier;

abstract class AbstractResourceApplier implements ResourceApplier
{
    /**
     * @return array<string, string|array<string, string|array<string, string|array<string, string|array<string, string|array<string, string|array<string, string|array<string, string>>>>>>>>
     *
     * @psalm-mutation-free
     */
    #[NoDiscard]
    abstract protected function getFields(): array;

    #[Override]
    public function apply(QueryBuilder $builder): QueryBuilder
    {
        $builder->from(
            sprintf('"%s"', $this->getTableName()),
            sprintf('"%s"', $this->getTableAlias()),
        );

        $applier = SelectApplier::fromNested($this->getFields());
        $applier->apply($builder);

        return $builder;
    }
}
