<?php


namespace App\DBAL;


use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Types\Type;

/**
 * Типы контактных данных.
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class ContactDetailsType extends Type
{

    const TYPE_NAME = 'contact_details_type';

    /** @var string Телефон */
    const PHONE = 'phone';
    /** @var string Адрес электронной почты */
    const EMAIL = 'email';
    /** @var string WhatsApp */
    const WHATSAPP = 'whatsapp';
    /** @var string Telegram */
    const TELEGRAM = 'telegram';
    /** @var string Instagram */
    const INSTAGRAM = 'instagram';
    /** @var string ВКонтакте */
    const VKONTAKTE = 'vkontakte';
    /** @var string Facebook */
    const FACEBOOK = 'facebook';
    /** @var string Skype */
    const SKYPE = 'skype';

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
     * @param array            $column
     * @param AbstractPlatform $platform
     *
     * @return string
     */
    public function getSQLDeclaration(array $column, AbstractPlatform $platform)
    {
        return "TINYINT(3)";
    }

    /**
     * @param mixed            $value
     * @param AbstractPlatform $platform
     *
     * @return mixed
     */
    public function convertToPHPValue($value, AbstractPlatform $platform)
    {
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
    }

    /**
     * @param mixed            $value
     * @param AbstractPlatform $platform
     *
     * @return int
     */
    public function convertToDatabaseValue($value, AbstractPlatform $platform): int
    {
        return self::convertToDBValue($value);
    }

    /**
     * @param $value
     *
     * @return int
     */
    public static function convertToDBValue($value): int
    {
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
     *
     * @return bool
     */
    public function requiresSQLCommentHint(AbstractPlatform $platform)
    {
        return true;
    }
}
