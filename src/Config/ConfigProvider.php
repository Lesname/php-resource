<?php

declare(strict_types=1);

namespace LesResource\Config;

use NoDiscard;
use LesResource\Identifier\Generator;

final class ConfigProvider
{
    /**
     * @param class-string<Generator\IdentifierGenerator> $useIdentifierGenerator
     */
    public function __construct(
        private readonly string $useIdentifierGenerator = Generator\Uuid7IdentifierGenerator::class,
    ) {}

    /**
     * @return array<string, mixed>
     */
    #[NoDiscard]
    public function __invoke(): array
    {
        return [
            'dependencies' => [
                'aliases' => [
                    Generator\IdentifierGenerator::class => $this->useIdentifierGenerator,
                ],
                'factories' => [
                    Generator\Uuid6IdentifierGenerator::class => Generator\Uuid6IdentifierGeneratorFactory::class,
                    Generator\Uuid7IdentifierGenerator::class => Generator\Uuid7IdentifierGeneratorFactory::class,
                ],
            ],
        ];
    }
}
