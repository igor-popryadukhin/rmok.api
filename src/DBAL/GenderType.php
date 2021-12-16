<?php


namespace App\DBAL;


use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Types\Type;

/**
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class GenderType extends Type
{

    const TYPE_NAME = "gender";

    const MALE = "male";
    const FEMALE = "female";
    const INDETERMINATE = "indeterminate";

    /**
     * @return string[]
     */
    public static function toArray(): array
    {
        return [
            self::MALE,
            self::FEMALE,
            self::INDETERMINATE,
        ];
    }

    /**
     * @param array            $column
     * @param AbstractPlatform $platform
     *
     * @return string
     */
    public function getSQLDeclaration(array $column, AbstractPlatform $platform)
    {
        return "TINYINT(1)";
    }

    /**
     * @param mixed            $value
     * @param AbstractPlatform $platform
     *
     * @return string|null
     */
    public function convertToPHPValue($value, AbstractPlatform $platform): ?string
    {
        switch ($value) {
            case 0: return self::INDETERMINATE;
            case 1: return self::MALE;
            case 2: return self::FEMALE;
            default: return null;
        }
    }

    /**
     * @param mixed            $value
     * @param AbstractPlatform $platform
     *
     * @return mixed
     */
    public function convertToDatabaseValue($value, AbstractPlatform $platform)
    {
        return self::convertToDBValue($value);
    }

    /**
     * @param string $value
     *
     * @return int|null
     */
    public static function convertToDBValue(string $value): ?int
    {
        switch ($value) {
            case self::INDETERMINATE: return 0;
            case self::MALE: return 1;
            case self::FEMALE: return 2;
            default: return null;
        }
    }

    /**
     * @return string
     */
    public function getName(): string
    {
        return self::TYPE_NAME;
    }

    /**
     * @param AbstractPlatform $platform
     *
     * @return bool
     */
    public function requiresSQLCommentHint(AbstractPlatform $platform): bool
    {
        return true;
    }
}
