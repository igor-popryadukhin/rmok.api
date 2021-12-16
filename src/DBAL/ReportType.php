<?php


namespace App\DBAL;


use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Types\Type;

/**
 * Class ReportType
 *
 * @package App\DBAL
 */
class ReportType extends Type
{

    const TYPE_NAME = 'report_type';

    const RECENT_CALLS = 'recent_calls';      // Последние звонки.
    const ALL_CALLS = 'all_calls';            // Все звонки.

    /**
     * @return string[]
     */
    public static function toArray(): array
    {
        return [
            self::RECENT_CALLS,
            self::ALL_CALLS
        ];
    }

    /**
     * @param array            $column
     * @param AbstractPlatform $platform
     *
     * @return string
     */
    public function getSQLDeclaration(array $column, AbstractPlatform $platform): string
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
                return self::RECENT_CALLS;
            case 2:
                return self::ALL_CALLS;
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
    public
    function convertToDatabaseValue($value, AbstractPlatform $platform)
    {
        switch ($value) {
            case self::RECENT_CALLS:
                return 1;
            case self::ALL_CALLS:
                return 2;
            default:
                return 0;
        }
    }

    /**
     * @return string
     */
    public
    function getName()
    {
        return self::TYPE_NAME;
    }

    /**
     * @param AbstractPlatform $platform
     *
     * @return bool
     */
    public
    function requiresSQLCommentHint(AbstractPlatform $platform): bool
    {
        return true;
    }
}
