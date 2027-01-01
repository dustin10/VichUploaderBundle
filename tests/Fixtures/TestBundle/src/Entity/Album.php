<?php

namespace Vich\TestBundle\Entity;

use Vich\TestBundle\Doctrine\BinaryId;

class Album
{
    public function __construct(protected BinaryId $id)
    {
    }

    public function getId(): BinaryId
    {
        return $this->id;
    }
}
