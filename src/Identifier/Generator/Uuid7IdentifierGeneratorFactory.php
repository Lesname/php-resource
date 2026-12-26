<?php

declare(strict_types=1);

namespace LesResource\Identifier\Generator;

use NoDiscard;
use Psr\Clock\ClockInterface;
use Psr\Container\ContainerInterface;

final class Uuid7IdentifierGeneratorFactory
{
    #[NoDiscard]
    public function __invoke(ContainerInterface $container): Uuid7IdentifierGenerator
    {
        $clock = $container->get(ClockInterface::class);
        assert($clock instanceof ClockInterface);

        return new Uuid7IdentifierGenerator($clock);
    }
}
