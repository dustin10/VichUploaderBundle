<?php

namespace Vich\TestBundle\Doctrine;

use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Types\Type;

/**
 * An object in PHP and bytes in the database, like the UUID types of symfony/uid and ramsey/uuid-doctrine.
 */
final class BinaryIdType extends Type
{
    public function getSQLDeclaration(array $column, AbstractPlatform $platform): string
    {
        return $platform->getBinaryTypeDeclarationSQL(['length' => 16, 'fixed' => true]);
    }

    public function convertToPHPValue(mixed $value, AbstractPlatform $platform): ?BinaryId
    {
        return null === $value ? null : new BinaryId($value);
    }

    public function convertToDatabaseValue(mixed $value, AbstractPlatform $platform): ?string
    {
        return $value?->bytes;
    }

    public function getName(): string
    {
        return 'binary_id';
    }
}
