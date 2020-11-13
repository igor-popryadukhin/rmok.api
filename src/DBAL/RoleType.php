<?php


namespace App\DBAL;


use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Types\Type;
use InvalidArgumentException;

/**
 * Class RoleType
 * @package App\DBAL
 */
class RoleType extends Type
{

    const ENUM_VISIBILITY   = 'role';

    const R_ADMIN           = 'r_admin';            // This is the administrator
    const R_LEADER_CC       = 'r_leader_cc';        // This is the head of the call center
    const R_LEADER_GROUP    = 'r_leader_group';     // This is the team leader
    const R_OPERATOR        = 'r_operator';         // This is the operator


    /**
     * @param array $fieldDeclaration
     * @param AbstractPlatform $platform
     * @return string
     */
    public function getSQLDeclaration(array $fieldDeclaration, AbstractPlatform $platform)
    {
        return "ENUM(" . implode(",", array_map(function ($e) {return "'$e'"; }, $this->toArray())) . ")";
    }

    /**
     * @param mixed $value
     * @param AbstractPlatform $platform
     * @return mixed
     */
    public function convertToPHPValue($value, AbstractPlatform $platform)
    {
        return $value;
    }

    /**
     * @param mixed $value
     * @param AbstractPlatform $platform
     * @return mixed
     */
    public function convertToDatabaseValue($value, AbstractPlatform $platform)
    {
        if (!in_array($value, $this->toArray())) {
            throw new InvalidArgumentException("Invalid role!");
        }
        return $value;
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
     * @return bool
     */
    public function requiresSQLCommentHint(AbstractPlatform $platform)
    {
        return true;
    }

    /**
     * @return string[]
     */
    public static function toArray(): array {
        return [
            self::R_ADMIN,
            self::R_LEADER_CC,
            self::R_LEADER_GROUP,
            self::R_OPERATOR
        ];
    }

	/**
	 * Converts a string value to an array.
	 * @param string $str
	 * @return array
	 */
	public static function strToArray(string $str): array {
		$items = explode(",", str_replace(" ", "", $str));
		$stack = [];
		foreach ($items as $item) {
			if (in_array($item, self::toArray())) {
				$stack[] = $item;
			}
		}
		return $stack;
	}
}
