<?php

declare(strict_types=1);

namespace LesResourceTest\Identifier\Generator;

use Random\Engine;
use DateTimeImmutable;
use Psr\Clock\ClockInterface;
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\CoversMethod;
use LesResource\Identifier\Generator\Uuid6IdentifierGenerator;

/**
 * Tests the UUID version 6 identifier generator and its generate method.
 */
#[CoversClass(Uuid6IdentifierGenerator::class)]
#[CoversMethod(Uuid6IdentifierGenerator::class, 'generate')]
class Uuid6IdentifierGeneratorTest extends TestCase
{
    public function testGenerateReturnsIdentifier(): void
    {
        $generator = new Uuid6IdentifierGenerator(
            new class implements ClockInterface {
                public function now(): DateTimeImmutable
                {
                    return new DateTimeImmutable('2026-12-21 00:00:00');
                }
            },
            new class implements Engine {
                public function generate(): string
                {
                    return str_repeat("\x00", 16);
                }
            },
        );

        self::assertSame('1f1fcd17-6ff4-6000-8000-000000000000', (string)$generator->generate());
    }

    public function testGenerateNotTheSame(): void
    {
        $generator = new Uuid6IdentifierGenerator(
            new class implements ClockInterface
            {
                public function now(): DateTimeImmutable
                {
                    return new DateTimeImmutable();
                }
            },
        );

        $first = (string)$generator->generate();
        $second = (string)$generator->generate();

        self::assertNotSame($first, $second);
    }
}
