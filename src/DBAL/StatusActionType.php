<?php


namespace Src\DBAL;


use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Types\Type;

/**
 * Class StatusActionType
 *
 * @package Src\DBAL
 */
class StatusActionType extends Type
{

    const TYPE_NAME = 'status_action';

    const MAKE_TASK = 'make_task';     // Создание задачи


	/**
	 * @param array $column
	 * @param AbstractPlatform $platform
	 * @return string
	 */
    public function getSQLDeclaration(array $column, AbstractPlatform $platform)
    {
		return "TINYINT(1)";
    }

    /**
     * @param mixed $value
     * @param AbstractPlatform $platform
     * @return mixed
     */
    public function convertToPHPValue($value, AbstractPlatform $platform)
    {
        switch ($value) {
			case 1: { return self::MAKE_TASK; }
			default: { return null; }
		}
    }

    /**
     * @param mixed $value
     * @param AbstractPlatform $platform
     * @return mixed
     */
    public function convertToDatabaseValue($value, AbstractPlatform $platform)
    {
		return self::convert($value);
    }

    /**
     * @return string
     */
    public function getName()
    {
        return self::TYPE_NAME;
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
            self::MAKE_TASK
        ];
    }

	public static function convert($value)
	{
		switch ($value) {
			case self::MAKE_TASK: { return 1; }
			default: { return null; }
		}
	}
}
