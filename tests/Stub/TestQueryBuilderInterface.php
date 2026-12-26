<?php

namespace Vich\UploaderBundle\Tests\Stub;

/**
 * Test interface for mocking Doctrine QueryBuilder objects.
 */
interface TestQueryBuilderInterface
{
    public function select(mixed ...$select): self;

    public function orderBy(mixed $sort, ?string $order = null): self;

    public function andWhere(mixed ...$where): self;

    public function setParameter(string|int $key, mixed $value, mixed $type = null): self;

    public function setMaxResults(?int $maxResults): self;

    public function getQuery(): TestQueryInterface;
}
