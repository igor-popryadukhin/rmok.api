<?php


namespace App\DBAL;


use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Types\Type;
use InvalidArgumentException;

/**
 * Class ContactHistoryType
 * @package App\DBAL
 */
class ContactHistoryType extends Type
{

    const TYPE_NAME   = 'contact_history_type';

    const COMMENT           = 'comment';            // This is the administrator
    const CALL       		= 'call';        // This is the head of the call center
    const MAIL    			= 'mail';     // This is the team leader


	/**
	 * @param array $column
	 * @param AbstractPlatform $platform
	 * @return string
	 */
    public function getSQLDeclaration(array $column, AbstractPlatform $platform)
    {
		return "TINYINT(3) NULL DEFAULT NULL";
    }

    /**
     * @param mixed $value
     * @param AbstractPlatform $platform
     * @return mixed
     */
    public function convertToPHPValue($value, AbstractPlatform $platform)
    {
        switch ($value) {
			case 1: {
				return self::COMMENT;
			}

			case 2: {
				return self::MAIL;
			}

			case 3: {
				return self::CALL;
			}
			default: {
				return null;
			}
		}
    }

    /**
     * @param mixed $value
     * @param AbstractPlatform $platform
     * @return mixed
     */
    public function convertToDatabaseValue($value, AbstractPlatform $platform)
    {
		if (!in_array($value, self::toArray())) {
			throw new InvalidArgumentException("Invalid value!");
		}
		switch ($value) {
			case self::COMMENT: {
				return 1;
			}

			case self::MAIL: {
				return 2;
			}

			case self::CALL: {
				return 3;
			}
		}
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
            self::CALL,
            self::COMMENT,
            self::MAIL
        ];
    }
}
