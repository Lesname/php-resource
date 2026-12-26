<?php

declare(strict_types=1);

namespace LesResource\Set;

use Override;
use NoDiscard;
use Traversable;
use EmptyIterator;
use IteratorAggregate;

/**
 * @implements IteratorAggregate<int, T>
 * @implements ResourceSet<T>
 *
 * @template T of \LesResource\Model\ResourceModel
 *
 * @psalm-immutable
 */
final class EmptyResourceSet implements IteratorAggregate, ResourceSet
{
    /**
     * @psalm-pure
     */
    #[Override]
    #[NoDiscard]
    public function getIterator(): Traversable
    {
        return new EmptyIterator();
    }

    /**
     * @psalm-pure
     */
    #[Override]
    #[NoDiscard]
    public function count(): int
    {
        return 0;
    }

    /**
     * @psalm-pure
     */
    #[Override]
    #[NoDiscard]
    public function jsonSerialize(): mixed
    {
        return [];
    }
}
