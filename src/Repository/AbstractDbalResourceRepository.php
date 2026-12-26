<?php

declare(strict_types=1);

namespace LesResource\Repository;

use Override;
use NoDiscard;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception;
use Doctrine\DBAL\Query\QueryBuilder;
use JsonException;
use LesResource\Repository\Parameters\Identifiers;
use LesDatabase\Query\Builder\Applier\PaginateApplier;
use LesHydrator\Hydrator;
use LesResource\Model\ResourceModel;
use LesResource\Repository\Dbal\Applier\ResourceApplier;
use LesResource\Repository\Exception\AbstractNoResourceWithId;
use LesResource\Repository\Exception\NoResourceFromBuilder;
use LesResource\Set\ArrayResourceSet;
use LesResource\Set\ResourceSet;
use LesValueObject\Composite\Paginate;
use LesValueObject\Enum\OrderDirection;
use LesValueObject\String\Format\Resource\Identifier;
use RuntimeException;

/**
 * @implements ResourceRepository<T>
 *
 * @template T of \LesResource\Model\ResourceModel
 */
abstract class AbstractDbalResourceRepository implements ResourceRepository
{
    /**
     * @psalm-mutation-free
     */
    #[NoDiscard]
    abstract protected function getResourceApplier(): ResourceApplier;

    /**
     * @return class-string<T>
     *
     * @psalm-mutation-free
     */
    #[NoDiscard]
    abstract protected function getResourceModelClass(): string;

    /**
     * @return class-string<AbstractNoResourceWithId>
     *
     * @psalm-mutation-free
     */
    #[NoDiscard]
    abstract protected function getNoResourceWithIdClass(): string;

    /**
     * @psalm-mutation-free
     */
    public function __construct(
        protected readonly Connection $db,
        protected readonly Hydrator $hydrator
    ) {}

    /**
     * @throws Exception
     */
    #[Override]
    #[NoDiscard]
    public function exists(Identifier $id): bool
    {
        $builder = $this->createBaseBuilder();
        $builder->select('count(*)');
        $this->applyWhereId($builder, $id);

        return $builder->fetchOne() > 0;
    }

    /**
     * @throws Exception
     * @throws JsonException
     */
    #[Override]
    #[NoDiscard]
    public function getWithId(Identifier $id): ResourceModel
    {
        $builder = $this->createResourceBuilder();
        $this->applyWhereId($builder, $id);

        try {
            return $this->getResourceFromBuilder($builder);
        } catch (NoResourceFromBuilder) {
            $class = $this->getNoResourceWithIdClass();
            throw new $class($id);
        }
    }

    /**
     * @throws Exception
     * @throws JsonException
     */
    #[Override]
    #[NoDiscard]
    public function getWithIds(Identifiers $ids): ResourceSet
    {
        $builder = $this->createResourceBuilder();
        $whereInList = [];
        $orderByList = [];

        $position = 0;

        foreach ($ids as $id) {
            $label = $builder->createNamedParameter($id->value);

            $orderByList[] = "when {$label} then {$position}";
            $whereInList[] = $label;

            $position += 1;
        }

        $whereInSqlList = implode(', ', $whereInList);
        $builder->andWhere("{$this->getIdColumn()} IN ({$whereInSqlList})");

        $orderBySqlList = implode(' ', $orderByList);
        $builder->addOrderBy("case {$this->getIdColumn()} {$orderBySqlList} end", 'ASC');

        return $this->getResourceSetFromBuilder($builder);
    }

    /**
     * @throws Exception
     * @throws JsonException
     */
    #[Override]
    #[NoDiscard]
    public function getByLastActivity(Paginate $paginate): ResourceSet
    {
        return $this->getResourceSetFromBuilder(
            $this->getByLastActivityBuilder($paginate),
        );
    }

    #[NoDiscard]
    protected function getByLastActivityBuilder(Paginate $paginate, ?OrderDirection $direction = null): QueryBuilder
    {
        $builder = $this->createResourceBuilder();
        (new PaginateApplier($paginate))->apply($builder);

        $direction ??= OrderDirection::Descending;
        $applier = $this->getResourceApplier();
        $builder->addOrderBy(
            sprintf('"%s".activity_last', $applier->getTableAlias()),
            $direction->asSQL(),
        );

        return $builder;
    }

    /**
     * @throws Exception
     */
    #[Override]
    #[NoDiscard]
    public function getCurrentVersion(Identifier $id): int
    {
        $builder = $this->db->createQueryBuilder();
        $builder->select('version');
        $this->applyWhereId($builder, $id);

        $applier = $this->getResourceApplier();
        $builder->from(
            sprintf('"%s"', $applier->getTableName()),
            sprintf('"%s"', $applier->getTableAlias()),
        );

        $result = $builder->fetchOne();
        assert(is_string($result) || $result === false);

        if ($result === false) {
            $class = $this->getNoResourceWithIdClass();
            throw new $class($id);
        }

        return (int)$result;
    }

    /**
     * @return T
     *
     * @throws JsonException
     * @throws NoResourceFromBuilder
     * @throws Exception
     */
    #[NoDiscard]
    protected function getResourceFromBuilder(QueryBuilder $builder): ResourceModel
    {
        $associative = $builder->fetchAssociative();

        if ($associative === false) {
            throw new NoResourceFromBuilder();
        }

        return $this->hydrateResource($associative);
    }

    /**
     * @return array<int, T>
     *
     * @throws JsonException
     * @throws Exception
     */
    #[NoDiscard]
    protected function getResourcesFromBuilder(QueryBuilder $builder): array
    {
        return array_map(
            fn(array $associative) => $this->hydrateResource($associative),
            $builder->fetchAllAssociative(),
        );
    }

    /**
     * @return ResourceSet<T>
     *
     * @throws JsonException
     * @throws Exception
     */
    #[NoDiscard]
    protected function getResourceSetFromBuilder(QueryBuilder $builder): ResourceSet
    {
        $resources = $this->getResourcesFromBuilder($builder);

        $maxResults = $builder->getMaxResults();
        $offset = $builder->getFirstResult();

        // When the amount of resources is less than the max results, we don't need to query the count
        $count = $offset !== 0 || (is_int($maxResults) && $maxResults <= count($resources))
            ? $this->getCountFromResultsBuilder($builder)
            : count($resources);

        return new ArrayResourceSet($resources, $count);
    }

    /**
     * @return int<0, max>
     *
     * @throws Exception
     */
    #[NoDiscard]
    protected function getCountFromResultsBuilder(QueryBuilder $builder): int
    {
        $result = $this->buildCountBuilder($builder)->fetchOne();

        if (is_string($result) && ctype_digit($result)) {
            $result = (int) $result;
        }

        if (!is_int($result)) {
            throw new RuntimeException();
        }

        if ($result < 0) {
            throw new RuntimeException();
        }

        return $result;
    }

    #[NoDiscard]
    protected function buildCountBuilder(QueryBuilder $builder): QueryBuilder
    {
        $countBuilder = clone $builder;

        $countBuilder->select("count(*)");
        $countBuilder->resetOrderBy();
        $countBuilder->resetGroupBy();
        $countBuilder->resetHaving();
        $countBuilder->distinct(false);

        // Resets limit/offset
        $countBuilder->setMaxResults(1);
        $countBuilder->setFirstResult(0);

        return $countBuilder;
    }

    #[NoDiscard]
    protected function createResourceBuilder(): QueryBuilder
    {
        $builder = $this->db->createQueryBuilder();
        $this->getResourceApplier()->apply($builder);

        return $builder;
    }

    #[NoDiscard]
    protected function createBaseBuilder(): QueryBuilder
    {
        $builder = $this->db->createQueryBuilder();

        $applier = $this->getResourceApplier();
        $builder->from(
            sprintf('"%s"', $applier->getTableName()),
            sprintf('"%s"', $applier->getTableAlias()),
        );

        return $builder;
    }

    /**
     * @param array<string, mixed> $array
     *
     * @return T
     *
     * @throws JsonException
     */
    #[NoDiscard]
    protected function hydrateResource(array $array): ResourceModel
    {
        return $this->hydrator->hydrate(
            $this->getResourceModelClass(),
            $this->decode($array),
        );
    }

    /**
     * @param array<string, mixed> $array
     *
     * @return array<string, mixed>
     *
     * @throws JsonException
     *
     * @psalm-suppress MixedAssignment
     */
    #[NoDiscard]
    protected function decode(array $array): array
    {
        foreach ($this->getJsonFields() as $field) {
            if (isset($array[$field]) && is_string($array[$field])) {
                $array[$field] = json_decode($array[$field], true, flags: JSON_THROW_ON_ERROR);
            }
        }

        return $this->unflatten($array);
    }

    /**
     * @return iterable<string>
     *
     * @psalm-pure
     */
    #[NoDiscard]
    protected function getJsonFields(): iterable
    {
        return [];
    }

    /**
     * @param array<string, mixed> $array
     *
     * @return array<string, mixed>
     *
     * @psalm-suppress MixedAssignment
     *
     * @psalm-mutation-free
     */
    #[NoDiscard]
    protected function unflatten(array $array): array
    {
        $process = $output = [];

        foreach ($array as $key => $value) {
            $keyParts = explode('.', $key, 2);

            if (count($keyParts) === 2) {
                if (!isset($process[$keyParts[0]])) {
                    $process[$keyParts[0]] = [];
                }

                $process[$keyParts[0]][$keyParts[1]] = $value;
            } else {
                $output[$key] = $value;
            }
        }

        foreach ($process as $key => $value) {
            $output[$key] = $this->unflatten($value);
        }

        return $output;
    }

    protected function applyWhereId(QueryBuilder $builder, Identifier $id): void
    {
        $builder->andWhere("{$this->getIdColumn()} = :id");
        $builder->setParameter('id', $id);
    }

    /**
     * @psalm-mutation-free
     */
    #[NoDiscard]
    protected function getIdColumn(): string
    {
        $applier = $this->getResourceApplier();
        $alias = trim($applier->getTableAlias(), '"');

        return sprintf(
            '"%s".id',
            $alias,
        );
    }
}
