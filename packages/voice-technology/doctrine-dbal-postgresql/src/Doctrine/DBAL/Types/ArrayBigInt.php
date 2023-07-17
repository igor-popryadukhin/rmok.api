<?php

namespace DDBALPostgres\Doctrine\DBAL\Types;

use Doctrine\DBAL\Platforms\AbstractPlatform;

class ArrayBigInt extends ArrayInt
{
    public function getName(): string
    {
        return Types::ARRAY_BIGINT;
    }

    public function getSQLDeclaration(array $column, AbstractPlatform $platform): string
    {
        return $platform->getDoctrineTypeMapping(Types::ARRAY_BIGINT);
    }
}
