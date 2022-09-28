<?php

namespace App\DBAL;

use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Types\Type;
use InvalidArgumentException;

/**
 * Типы контактных данных.
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class ContactDetailsType extends Type
{
    public const TYPE_NAME = 'contact_details_type';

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

    /**
     * @return string
     */
    public function getSQLDeclaration(array $column, AbstractPlatform $platform): string
    {
        return 'SMALLINT';
    }

    /**
     * @param mixed $value
     *
     * @return mixed
     */
    public function convertToPHPValue($value, AbstractPlatform $platform)
    {
        return self::convert($value, 'php');
    }

    /**
     * @param mixed $value
     */
    public function convertToDatabaseValue($value, AbstractPlatform $platform): int
    {
        return self::convert($value, 'db');
    }

    /**
     * @param $value
     */
    public static function convertToDBValue($value): int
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
                    default => 0,
                };

            case 'php':
                switch ($value) {
                    case 1: return self::PHONE;
                    case 2: return self::EMAIL;
                    case 3: return self::WHATSAPP;
                    case 4: return self::TELEGRAM;
                    case 5: return self::INSTAGRAM;
                    case 6: return self::VKONTAKTE;
                    case 7: return self::FACEBOOK;
                    case 8: return self::SKYPE;
                    default: return null;
                }

                // no break
            default: throw new InvalidArgumentException('The "to" argument only accepts the following db|php values');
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
     * @return bool
     */
    public function requiresSQLCommentHint(AbstractPlatform $platform)
    {
        return true;
    }
}
