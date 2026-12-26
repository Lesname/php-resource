<?php

declare(strict_types=1);

namespace LesResource\Identifier\Generator;

use NoDiscard;
use LesValueObject\String\Format\Resource\Identifier;

interface IdentifierGenerator
{
    #[NoDiscard]
    public function generate(): Identifier;
}
