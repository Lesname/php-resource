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

final class Uuid6IdentifierGenerator implements IdentifierGenerator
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
        $unixTimestamp = $timestamp / 1000;

        $gregorianOffset = 12_219_292_800;

        $seconds = (int) floor($unixTimestamp);
        $fraction = fmod($unixTimestamp, 1);

        $timestamp = ($seconds + $gregorianOffset) * 10_000_000
            + (int) floor($fraction * 10_000_000.0);

        $timeHigh = ($timestamp >> 28) & 0xFFFFFFFF;
        $timeMid  = ($timestamp >> 12) & 0xFFFF;
        $timeLow  = $timestamp & 0xFFF;

        $uuid = pack('Nn', $timeHigh, $timeMid)
            . pack('n', $timeLow)
            . $this->randomizer->getBytes(8);

        $uuid[6] = chr((ord($uuid[6]) & 0x0F) | 0x60);
        $uuid[8] = chr((ord($uuid[8]) & 0x3F) | 0x80);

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
