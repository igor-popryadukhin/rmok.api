<?php


namespace Src\DBAL;


use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Types\Type;

/**
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class AutodialerModeType extends Type
{

    const TYPE_NAME = "autodialer_mode_type";

    const PREDICTIVE = "predictive";
    const PROGRESSIVE = "progressive";

    /**
     * @return string[]
     */
    public static function toArray(): array
    {
        return [
            self::PREDICTIVE,
            self::PROGRESSIVE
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
        return "TINYINT(1)";
    }

    /**
     * @param mixed            $value
     * @param AbstractPlatform $platform
     *
     * @return string|null
     */
    public function convertToPHPValue($value, AbstractPlatform $platform): ?string
    {
        return match ($value) {
            "0" => self::PROGRESSIVE,
            "1" => self::PREDICTIVE,
            default => null,
        };
    }


    /**
     * @param mixed            $value
     * @param AbstractPlatform $platform
     *
     * @return int
     */
    public function convertToDatabaseValue($value, AbstractPlatform $platform): int
    {
        return match ($value) {
            self::PROGRESSIVE => 0,
            self::PREDICTIVE => 1,
            default => 0
        };
    }

    /**
     * @return string
     */
    public function getName(): string
    {
        return self::TYPE_NAME;
    }

    /**
     * @param AbstractPlatform $platform
     *
     * @return bool
     */
    public function requiresSQLCommentHint(AbstractPlatform $platform): bool
    {
        return true;
    }
}
