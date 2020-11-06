<?php


namespace App\DBAL;


use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Types\Type;
use InvalidArgumentException;

/**
 * Class ContactCallType
 * @package App\DBAL
 */
class ContactCallDirectionType extends Type
{

    const TYPE_NAME   		= 'contact_call_direction_type';

    const INCOMING          = 'incoming';            // Входящий
    const INCOMING_CANCELED = 'incoming_canceled';   // Входящий отменён
    const OUTGOING          = 'outgoing';            // Исходящий
    const OUTGOING_CANCELED = 'outgoing_canceled';   // Исходящий отменён
    const MISSED       		= 'missed';        		 // Пропущенный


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
			case 1: { return self::INCOMING; }
			case 2: { return self::INCOMING_CANCELED; }
			case 3: { return self::OUTGOING; }
			case 4: { return self::OUTGOING_CANCELED; }
			case 5: { return self::MISSED; }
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
			case self::INCOMING: { return 1; }
			case self::INCOMING_CANCELED: { return 2; }
			case self::OUTGOING: { return 3; }
			case self::OUTGOING_CANCELED: { return 4; }
			case self::MISSED: { return 5; }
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
            self::INCOMING,
            self::INCOMING_CANCELED,
            self::OUTGOING,
            self::OUTGOING_CANCELED,
            self::MISSED
        ];
    }
}
