<?php


namespace Src\DTO;

use DatePeriod;
use Doctrine\ORM\AbstractQuery;

/**
 * Class UserRepositoryFindUsersParams
 *
 * @package Src\DTO
 */
class UserRepositoryFindUsersParams
{
    /**
     * Идентификаторы пользователей, для выборки целевых записей
     * -----------------------------
     * По умолчанию - пустой массив.
     *
     * @var array
     */
    public array $ids = [];

    /**
     * Массив идентификаторов проектов.
     *
     * @var array
     */
    public array $project_ids = [];

    /**
     * Строка поискового запроса.
     * ----------------------------
     * По умолчанию - пустая строка
     *
     * @var string
     */
    public string $q = "";

    /**
     * Дата создания контакта.
     * -----------------------------
     * По умолчанию - null
     *
     * @var DatePeriod
     */
    public ?DatePeriod $created_at = null;

    /**
     * Сортировка по заданным полям
     *
     * @var array
     */
    public array $sort_by = [];

    /**
     * Смещение относительно первого найденного элемента для выборки определенного подмножества.
     * -----------------------------------------------------------------------------------------
     * По умолчанию - 0
     *
     * @var int
     */
    public int $offset = 0;

    /**
     * Количество возвращаемых элементов.
     * -------------------------------------
     * По умолчанию - 50
     *
     * @var int
     */
    public ?int $count = 50;

    /**
     * Создавать дополнительный запрос для подсчёта количества данных по ранее заданным критериям?
     *
     * @var bool
     */
    public bool $count_amount = true;

    /**
     * Режим гидратации
     *
     * @var int
     */
    public int $hydration_mode = AbstractQuery::HYDRATE_OBJECT;
}