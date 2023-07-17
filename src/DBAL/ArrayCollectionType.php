<?php

namespace App\DBAL;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Types\DateTimeType;
use Exception;

/**
 * ArrayCollectionType.
 */
class ArrayCollectionType extends DateTimeType
{
    public function getSQLDeclaration(array $column, AbstractPlatform $platform): string
    {
        return $platform->getJsonTypeDeclarationSQL($column);
    }

    /**
     * @param mixed $value
     *
     * @return false|string
     *
     * @throws Exception
     */
    public function convertToDatabaseValue($value, AbstractPlatform $platform): bool|string
    {
        if (!is_array($value)) {
            throw new Exception('Invalid type');
        }

        return json_encode($value);
    }

    /**
     * @param mixed $value
     * @param AbstractPlatform $platform
     * @return mixed
     */
    public function convertToPHPValue($value, AbstractPlatform $platform): mixed
    {
        $array = json_decode($value);

        if (null === $array) {
            return new ArrayCollection();
        }

        return new ArrayCollection($array);
    }
}
