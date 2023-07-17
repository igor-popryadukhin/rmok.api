<?php

namespace App\DBAL;

use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Types\Type;

/**
 * Class ContactLastActionType.
 */
class ContactLastActionType extends Type
{
    public const TYPE_NAME = 'contact_last_action_type';

    /** @var string Телефон */
    public const PHONE = 'phone';
    /** @var string Адрес электронной почты */
    public const EMAIL = 'email';
    /** @var string WhatsApp */
    public const WHATSAPP = 'whatsapp';
    /** @var string Telegram */
    public const TELEGRAM = 'telegram';
    /** @var string Instagram */
    public const INSTAGRAM = 'instagram';
    /** @var string ВКонтакте */
    public const VKONTAKTE = 'vkontakte';
    /** @var string Facebook */
    public const FACEBOOK = 'facebook';
    /** @var string Skype */
    public const SKYPE = 'skype';

    /**
     * @return string[]
     */
    public static function toArray(): array
    {
        return [
            self::PHONE,
            self::EMAIL,
            self::WHATSAPP,
            self::TELEGRAM,
            self::INSTAGRAM,
            self::VKONTAKTE,
            self::FACEBOOK,
            self::SKYPE,
        ];
    }

    public function getSQLDeclaration(array $column, AbstractPlatform $platform): string
    {
        return 'SMALLINT';
    }

    /**
     * @param mixed $value
     */
    public function convertToPHPValue($value, AbstractPlatform $platform): ?string
    {
        return self::convert($value, 'php');
    }

    /**
     * @param mixed $value
     */
    public function convertToDatabaseValue($value, AbstractPlatform $platform): string|int|null
    {
        return self::convert($value, 'db');
    }

    /**
     * @param $value
     */
    public static function convert($value, string $to): int|string|null
    {
        switch ($to) {
            case 'db':
                return match ($value) {
                    self::PHONE => 1,
                    self::EMAIL => 2,
                    self::WHATSAPP => 3,
                    self::TELEGRAM => 4,
                    self::INSTAGRAM => 5,
                    self::VKONTAKTE => 6,
                    self::FACEBOOK => 7,
                    self::SKYPE => 8,
                    default => null,
                };

            case 'php':
                return match ($value) {
                    1 => self::PHONE,
                    2 => self::EMAIL,
                    3 => self::WHATSAPP,
                    4 => self::TELEGRAM,
                    5 => self::INSTAGRAM,
                    6 => self::VKONTAKTE,
                    7 => self::FACEBOOK,
                    8 => self::SKYPE,
                    default => null,
                };

            default: throw new \InvalidArgumentException('The "to" argument only accepts the following db|php values');
        }
    }

    /**
     * @return string
     */
    public function getName()
    {
        return self::TYPE_NAME;
    }

    public function requiresSQLCommentHint(AbstractPlatform $platform): bool
    {
        return true;
    }
}
