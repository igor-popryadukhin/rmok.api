<?php


namespace App\DBAL;


use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Types\Type;

/**
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class TaskStateType extends Type
{

    const TYPE_NAME = 'task_state_type';

    /** @var string Выполнено */
    const DONE = 'done';

    /** @var string В ожидании выполнения */
    const PENDING = 'pending';


    /**
     * @param array            $column
     * @param AbstractPlatform $platform
     *
     * @return string
     */
    public function getSQLDeclaration(array $column, AbstractPlatform $platform)
    {
        return "TINYINT(1)";
    }

    /**
     * @param mixed            $value
     * @param AbstractPlatform $platform
     *
     * @return string|null
     */
    public function convertToPHPValue($value, AbstractPlatform $platform): string|null
    {
        return self::convert($value, "php");
    }

    /**
     * @param mixed            $value
     * @param AbstractPlatform $platform
     *
     * @return int|null
     */
    public function convertToDatabaseValue($value, AbstractPlatform $platform): ?int
    {
        return self::convert($value, "db");
    }


    /**
     * @return string[]
     */
    public static function toArray(): array
    {
        return [
            self::DONE,
            self::PENDING,
        ];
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

    /**
     * @param        $value
     * @param string $to
     *
     * @return int|string|null
     */
    public static function convert($value, string $to): int|string|null
    {
        switch ($to) {
            case "db": {
                return match ($value) {
                    self::PENDING => 0,
                    self::DONE => 1
                };
            }

            case "php": {
                switch ($value) {
                    case 0: return self::PENDING;
                    case 1: return self::DONE;
                }
            }

            default: throw new \InvalidArgumentException("The \"to\" argument only accepts the following db|php values");
        }

    }
}
