<?php

declare(strict_types=1);

namespace LesResourceTest\Identifier\Generator;

use Random\Engine;
use DateTimeImmutable;
use Psr\Clock\ClockInterface;
use LesResource\Identifier\Generator\Uuid7IdentifierGenerator;
use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(Uuid7IdentifierGenerator::class)]
class Uuid7IdentifierGeneratorTest extends TestCase
{
    public function testGenerateReturnsIdentifier(): void
    {
        $generator = new Uuid7IdentifierGenerator(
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

        self::assertSame('01a295e5-e000-7000-8000-000000000000', (string)$generator->generate());
    }

    public function testGenerateNotTheSame(): void
    {
        $generator = new Uuid7IdentifierGenerator(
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
