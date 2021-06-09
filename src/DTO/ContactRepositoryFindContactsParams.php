<?php


namespace Src\DTO;

use DatePeriod;
use Doctrine\ORM\AbstractQuery;

/**
 * Class ContactRepositoryFindContactsParams
 *
 * @package Src\DTO
 */
class ContactRepositoryFindContactsParams
{
    /**
     * Идентификаторы контактов, для выборки целевых записей
     * -----------------------------
     * По умолчанию - пустой массив.
     *
     * @var array
     */
    public array $ids = [];

    /**
     * Идентификаторы пользователей
     * -----------------------------
     * По умолчанию - пустой массив.
     *
     * @var array
     */
    public array $users_ids = [];

    /**
     * Массив идентификаторов проектов.
     *
     * @var array
     */
    public array $project_ids = [];

    /**
     * Массив идентификаторов групп.
     *
     * @var array
     */
    public array $group_ids = [];

    /**
     * Массив идентификаторов тегов.
     *
     * @var array
     */
    public array $tags = [];

    /**
     * Строка поискового запроса.
     * ----------------------------
     * По умолчанию - пустая строка
     *
     * @var string
     */
    public string $q = "";

    /**
     * Дата последнего прозвона.
     * -----------------------------
     * По умолчанию - null
     *
     * Передайте параметр класса DatePeriod, что бы выбрать все элементы по заданному периоду.
     *
     * @var DatePeriod|null
     */
    public ?DatePeriod $last_call_at = null;

    /**
     * Позвонили.
     * -----------------------------
     * По умолчанию - null
     *
     * true  - Вернёт все контакты, которым позвонили.
     * false  - Вернёт все контакты, которым не звонили.
     *
     * @var boolean|null
     */
    public ?bool $call_up = null;

    /**
     * Дата создания контакта.
     * -----------------------------
     * По умолчанию - null
     *
     * @var DatePeriod
     */
    public ?DatePeriod $created_at = null;

    /**
     * Задачи.
     * -----------------------------
     * По умолчанию - null
     *
     * Доступные варианты:
     * - available    За контактом закреплена хотя бы одна задача.
     * - unavailable  За контактом нет закреплённых задач
     * - overdue      За контактом закреплена хотя бы одна задача, а так же имеет просрочку.
     * - not_overdue  За контактом закреплена хотя бы одна задача, а иак же не имеет просрочки.
     *
     * @var string
     */
    public ?string $task = null;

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

    /**
     * Идентификаторы тегов
     *
     * @var mixed
     */
    public array $tag_ids = [];

    /**
     * Идентификатор статусов
     *
     * @var mixed
     */
    public $status_ids = [];
}