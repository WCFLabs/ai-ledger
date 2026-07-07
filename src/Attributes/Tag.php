<?php

namespace WCFLabs\AiLedger\Attributes;

use Attribute;

#[Attribute(Attribute::TARGET_CLASS | Attribute::IS_REPEATABLE)]
final class Tag
{
    /** @var string[] */
    public readonly array $names;

    public function __construct(string ...$names)
    {
        $this->names = $names;
    }
}
