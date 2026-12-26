<?php

declare(strict_types=1);

namespace LesResource\Identifier\Generator;

use NoDiscard;
use Psr\Clock\ClockInterface;
use Psr\Container\ContainerInterface;

final class Uuid6IdentifierGeneratorFactory
{
    #[NoDiscard]
    public function __invoke(ContainerInterface $container): Uuid6IdentifierGenerator
    {
        $clock = $container->get(ClockInterface::class);
        assert($clock instanceof ClockInterface);

        return new Uuid6IdentifierGenerator($clock);
    }
}
