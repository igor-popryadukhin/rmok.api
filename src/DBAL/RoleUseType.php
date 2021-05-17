<?php


namespace Src\DBAL;


use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Types\Type;
use InvalidArgumentException;

/**
 * Class RoleUseType
 *
 * @package Src\DBAL
 */
class RoleUseType extends Type
{

    const ENUM_VISIBILITY = 'role_use';

    const FOR_ADMINISTRATION = 'for_administration';   // Используется для администрирования
    const FOR_CALLS = 'for_calls';            // Используется для звонков

    /**
     * Converts a string value to an array.
     *
     * @param string $str
     *
     * @return array
     */
    public static function strToArray(string $str): array
    {
        $items = explode(",", str_replace(" ", "", $str));
        $stack = [];
        foreach ($items as $item) {
            if (in_array($item, self::toArray())) {
                $stack[] = $item;
            }
        }
        return $stack;
    }

    /**
     * @param array            $fieldDeclaration
     * @param AbstractPlatform $platform
     *
     * @return string
     */
    public function getSQLDeclaration(array $fieldDeclaration, AbstractPlatform $platform)
    {
        return "TINYINT(3)";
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
            case 1:
                return self::FOR_ADMINISTRATION;
            case 2:
                return self::FOR_CALLS;
            default:
                return null;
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
        if (!in_array($value, $this->toArray())) {
            throw new InvalidArgumentException("Invalid role!");
        }
        return self::convert($value);
    }

    /**
     * @return string[]
     */
    public static function toArray(): array
    {
        return [
            self::FOR_ADMINISTRATION,
            self::FOR_CALLS
        ];
    }

    /**
     * @param $value
     *
     * @return int|null
     */
    public static function convert($value)
    {
        switch ($value) {
            case self::FOR_ADMINISTRATION:
                return 1;
            case self::FOR_CALLS:
                return 2;
            default:
                return null;
        }
    }

    /**
     * @return string
     */
    public function getName()
    {
        return self::ENUM_VISIBILITY;
    }

    /**
     * @param AbstractPlatform $platform
     *
     * @return bool
     */
    public function requiresSQLCommentHint(AbstractPlatform $platform)
    {
        return true;
    }
}
