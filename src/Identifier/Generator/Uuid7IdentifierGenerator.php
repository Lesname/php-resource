<?php

declare(strict_types=1);

namespace LesResource\Identifier\Generator;

use Override;
use NoDiscard;
use Random\Engine;
use Random\Randomizer;
use Psr\Clock\ClockInterface;
use LesValueObject\String\Exception\TooLong;
use LesValueObject\String\Exception\TooShort;
use LesValueObject\String\Format\Exception\NotFormat;
use LesValueObject\String\Format\Resource\Identifier;

final class Uuid7IdentifierGenerator implements IdentifierGenerator
{
    private readonly Randomizer $randomizer;

    public function __construct(
        private readonly ClockInterface $clock,
        ?Engine $engine = null,
    ) {
        $this->randomizer = new Randomizer($engine);
    }

    /**
     * @throws NotFormat
     * @throws TooLong
     * @throws TooShort
     */
    #[Override]
    #[NoDiscard]
    public function generate(): Identifier
    {
        $timestamp = (int)$this->clock->now()->format('Uv');

        $uuid = pack(
            'C6',
            ($timestamp >> 40) & 0xff,
            ($timestamp >> 32) & 0xff,
            ($timestamp >> 24) & 0xff,
            ($timestamp >> 16) & 0xff,
            ($timestamp >> 8)  & 0xff,
            $timestamp & 0xff,
        );

        $uuid .= $this->randomizer->getBytes(10);

        // Set version = 7 (0111xxxx)
        $uuid[6] = chr((ord($uuid[6]) & 0x0f) | 0x70);
        $uuid[8] = chr((ord($uuid[8]) & 0x3f) | 0x80);

        $hex = bin2hex($uuid);

        return new Identifier(
            sprintf(
                '%s-%s-%s-%s-%s',
                substr($hex, 0, 8),
                substr($hex, 8, 4),
                substr($hex, 12, 4),
                substr($hex, 16, 4),
                substr($hex, 20, 12),
            ),
        );
    }
}
