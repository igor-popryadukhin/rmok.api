<?php

namespace App\DBAL;

use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Types\Type;
use InvalidArgumentException;

/**
 * Class RoleType.
 */
class RoleType extends Type
{
    public const ENUM_VISIBILITY = 'role';

    // TODO: больше нигде не используются (deprecated),
    //       удалить/исключить вместе с классом
    public const R_ADMIN = 'r_admin';            // This is the administrator
    public const R_LEADER_CC = 'r_leader_cc';        // This is the head of the call center
    public const R_TEAM_LEADER = 'r_team_leader';      // This is the team leader
    public const R_OPERATOR = 'r_operator';         // This is the operator

    /**
     * Converts a string value to an array.
     */
    public static function strToArray(string $str): array
    {
        $items = explode(',', str_replace(' ', '', $str));
        $stack = [];
        foreach ($items as $item) {
            if (in_array($item, self::toArray())) {
                $stack[] = $item;
            }
        }

        return $stack;
    }

    /**
     * @return string
     */
    public function getSQLDeclaration(array $fieldDeclaration, AbstractPlatform $platform): string
    {
        return 'ENUM('.implode(',', array_map(function ($e) {
            return "'$e'";
        }, $this->toArray())).')';
    }

    /**
     * @return string[]
     */
    public static function toArray(): array
    {
        return [
            self::R_ADMIN,
            self::R_LEADER_CC,
            self::R_TEAM_LEADER,
            self::R_OPERATOR,
        ];
    }

    /**
     * @param mixed $value
     *
     * @return mixed
     */
    public function convertToPHPValue($value, AbstractPlatform $platform)
    {
        return $value;
    }

    /**
     * @param mixed $value
     *
     * @return mixed
     */
    public function convertToDatabaseValue($value, AbstractPlatform $platform)
    {
        if (!in_array($value, $this->toArray())) {
            throw new InvalidArgumentException('Invalid role!');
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
     * @return bool
     */
    public function requiresSQLCommentHint(AbstractPlatform $platform)
    {
        return true;
    }
}
