<?php

namespace Vich\TestBundle\Doctrine;

final readonly class BinaryId implements \Stringable
{
    public function __construct(public string $bytes)
    {
    }

    public function __toString(): string
    {
        return \bin2hex($this->bytes);
    }
}
