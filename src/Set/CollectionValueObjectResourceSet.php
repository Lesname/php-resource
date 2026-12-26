<?php

declare(strict_types=1);

namespace LesResource\Set;

use Override;
use NoDiscard;
use Traversable;
use IteratorAggregate;
use LesValueObject\Collection\CollectionValueObject;

/**
 * @implements IteratorAggregate<int, T>
 * @implements ResourceSet<T>
 *
 * @template T of \LesResource\Model\ResourceModel
 *
 * @psalm-immutable
 */
final class CollectionValueObjectResourceSet implements IteratorAggregate, ResourceSet
{
    /**
     * @param CollectionValueObject<T> $collection
     * @param int<0, max> $count
     */
    public function __construct(
        private readonly CollectionValueObject $collection,
        private readonly int $count,
    ) {}

    /**
     * @return Traversable<int, T>
     */
    #[Override]
    #[NoDiscard]
    public function getIterator(): Traversable
    {
        return $this->collection;
    }

    /**
     * @return CollectionValueObject<T>
     */
    #[Override]
    #[NoDiscard]
    public function jsonSerialize(): CollectionValueObject
    {
        return $this->collection;
    }

    #[Override]
    #[NoDiscard]
    public function count(): int
    {
        return $this->count;
    }
}
