<?php


namespace App\DBAL;


use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Types\Type;
use InvalidArgumentException;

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
     * @return mixed
     */
    public function convertToPHPValue($value, AbstractPlatform $platform): mixed
    {
        switch ($value) {
            case 0:
                return self::PENDING;
            case 1:
                return self::DONE;
            default: return null;
        }
    }

    /**
     * @param mixed            $value
     * @param AbstractPlatform $platform
     *
     * @return int|null
     */
    public function convertToDatabaseValue($value, AbstractPlatform $platform): ?int
    {
        return self::convertToDBValue($value);
    }

    /**
     * @param string $value
     *
     * @return int|null
     */
    public static function convertToDBValue(string $value): ?int
    {
        return match ($value) {
            self::DONE => 1,
            self::PENDING => 0,
            default => throw new InvalidArgumentException(sprintf("Invalid argument \"%s\", available values [%s]", self::toArray(), implode(", ", self::toArray()))),
        };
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
}
