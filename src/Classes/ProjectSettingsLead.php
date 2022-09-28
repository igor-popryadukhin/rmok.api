<?php

namespace App\Classes;

/**
 * Параметры для построения запросов очередности лидов.
 *
 * Class ProjectSettingsLead
 *
 * @TODO Параметры перенести в БД. Сделать DTO
 */
class ProjectSettingsLead
{
    /**
     * Проекты.
     *
     * @var array|string[]
     */
    protected array $projectName = [
        'pr01' => 'Халва - активации',
        'pr02' => 'МТС КК продажи',
        'pr03' => 'Райфф КК продажи',
        'pr04' => 'Тинькофф КК продажи',
    ];

    /**
     * Настройки для запросов.
     *
     * @var array|\array[][]
     */
    protected array $projectSettings = [
        'pr01' => [
            [
                'rang_sort' => 1, // Порядок сортировки*
                'new_lead' => 0, // Признак нового Лида*
                'contact_time' => '20:00', // Время у контакта
                'call_time_condition' => null, // Условие для времени звонка
                'call_time' => null, // Время звонка
                'call_count' => null, // Кол-во звонков
                'days' => null, // Кол-во дней к сегодняшней дате
                'status' => 'Поздний лид', // "Поздний лид" // Статус звонка*
            ],
            [
                'rang_sort' => 2,
                'new_lead' => 0,
                'contact_time' => null,
                'call_time_condition' => null,
                'call_time' => null,
                'call_count' => null,
                'days' => null,
                'status' => 'Занят. Перезвонить',
            ],
            [
                'rang_sort' => 3,
                'new_lead' => 1,
                'contact_time' => null,
                'call_time_condition' => '<',
                'call_time' => '15:00',
                'call_count' => 2,
                'days' => null,
                'status' => 'Текущий недозвон',
            ],
            [
                'rang_sort' => 4,
                'new_lead' => 0,
                'contact_time' => null,
                'call_time_condition' => null,
                'call_time' => null,
                'call_count' => null,
                'days' => 21,
                'status' => 'Обещает забрать',
            ],
            [
                'rang_sort' => 3,
                'new_lead' => 1,
                'contact_time' => null,
                'call_time_condition' => '<',
                'call_time' => '15:00',
                'call_count' => 2,
                'days' => null,
                'status' => 'Текущий недозвон',
            ],
            [
                'rang_sort' => 6,
                'new_lead' => 0,
                'contact_time' => null,
                'call_time_condition' => null,
                'call_time' => null,
                'call_count' => 1,
                'days' => null,
                'status' => 'Обещалка(текущий недозвон )',
            ],
            [
                'rang_sort' => 7,
                'new_lead' => 0,
                'contact_time' => null,
                'call_time_condition' => null,
                'call_time' => null,
                'call_count' => null,
                'days' => null,
                'status' => 'Обещалка(недозвон )',
            ],
            [
                'rang_sort' => 3,
                'new_lead' => 1,
                'contact_time' => null,
                'call_time_condition' => '<',
                'call_time' => '17:00',
                'call_count' => 3,
                'days' => null,
                'status' => 'Текущий недозвон',
            ],
            [
                'rang_sort' => 8,
                'new_lead' => 0,
                'contact_time' => null,
                'call_time_condition' => null,
                'call_time' => null,
                'call_count' => null,
                'days' => null,
                'status' => 'Текущий недозвон',
            ],
            [
                'rang_sort' => 9,
                'new_lead' => 0,
                'contact_time' => null,
                'call_time_condition' => null,
                'call_time' => null,
                'call_count' => null,
                'days' => null,
                'status' => 'Недозвон',
            ],
            [
                'rang_sort' => 10,
                'new_lead' => 0,
                'contact_time' => null,
                'call_time_condition' => null,
                'call_time' => null,
                'call_count' => null,
                'days' => 7,
                'status' => 'Финальный недозвон',
            ],
        ],
        'pr02' => [
            [
                'rang_sort' => 1, // Порядок сортировки*
                'new_lead' => 0, // Признак нового Лида*
                'contact_time' => '19:00', // Время у контакта
                'call_time_condition' => null, // Условие для времени звонка
                'call_time' => null, // Время звонка
                'call_count' => null, // Кол-во звонков
                'days' => null, // Кол-во дней к сегодняшней дате
                'status' => 'Поздний лид', // "Поздний лид" // Статус звонка*
            ],
            [
                'rang_sort' => 2,
                'new_lead' => 0,
                'contact_time' => null,
                'call_time_condition' => null,
                'call_time' => null,
                'call_count' => null,
                'days' => null,
                'status' => 'Занят.перезонить',
            ],
            [
                'rang_sort' => 3,
                'new_lead' => 1,
                'contact_time' => null,
                'call_time_condition' => null,
                'call_time' => null,
                'call_count' => 1,
                'days' => null,
                'status' => null,
            ],
            [
                'rang_sort' => 4,
                'new_lead' => 0,
                'contact_time' => null,
                'call_time_condition' => null,
                'call_time' => null,
                'call_count' => 1,
                'days' => 2,
                'status' => 'Недозвон',
            ],
            [
                'rang_sort' => 4,
                'new_lead' => 0,
                'contact_time' => null,
                'call_time_condition' => null,
                'call_time' => null,
                'call_count' => 1,
                'days' => 2,
                'status' => 'Текущий недозвон',
            ],
            [
                'rang_sort' => 3,
                'new_lead' => 1,
                'contact_time' => null,
                'call_time_condition' => '<',
                'call_time' => '13:00',
                'call_count' => 2,
                'days' => null,
                'status' => 'Текущий недозвон',
            ],
            [
                'rang_sort' => 5,
                'new_lead' => 0,
                'contact_time' => null,
                'call_time_condition' => null,
                'call_time' => null,
                'call_count' => 2,
                'days' => 2,
                'status' => 'Недозвон',
            ],
            [
                'rang_sort' => 5,
                'new_lead' => 0,
                'contact_time' => null,
                'call_time_condition' => null,
                'call_time' => null,
                'call_count' => 2,
                'days' => 2,
                'status' => 'Текущий недозвон',
            ],
            [
                'rang_sort' => 3,
                'new_lead' => 1,
                'contact_time' => null,
                'call_time_condition' => '<',
                'call_time' => '15:00',
                'call_count' => 3,
                'days' => null,
                'status' => 'Текущий недозвон',
            ],
            [
                'rang_sort' => 6,
                'new_lead' => 0,
                'contact_time' => null,
                'call_time_condition' => null,
                'call_time' => null,
                'call_count' => 3,
                'days' => 2,
                'status' => 'Недозвон',
            ],
            [
                'rang_sort' => 6,
                'new_lead' => 0,
                'contact_time' => null,
                'call_time_condition' => null,
                'call_time' => null,
                'call_count' => 3,
                'days' => 2,
                'status' => 'Текущий недозвон',
            ],
            [
                'rang_sort' => 7,
                'new_lead' => 0,
                'contact_time' => null,
                'call_time_condition' => null,
                'call_time' => null,
                'call_count' => null,
                'days' => 7,
                'status' => 'Финальный недозвон',
            ],
            [
                'rang_sort' => 7,
                'new_lead' => 0,
                'contact_time' => null,
                'call_time_condition' => null,
                'call_time' => null,
                'call_count' => null,
                'days' => 7,
                'status' => 'Не готов называть паспортные данные',
            ],
        ],
        'pr03' => [
            [
                'rang_sort' => 1, // Порядок сортировки*
                'new_lead' => 0, // Признак нового Лида*
                'contact_time' => '19:00', // Время у контакта
                'call_time_condition' => null, // Условие для времени звонка
                'call_time' => null, // Время звонка
                'call_count' => null, // Кол-во звонков
                'days' => null, // Кол-во дней к сегодняшней дате
                'status' => 'Поздний лид', // "Поздний лид" // Статус звонка*
            ],
            [
                'rang_sort' => 2,
                'new_lead' => 0,
                'contact_time' => null,
                'call_time_condition' => null,
                'call_time' => null,
                'call_count' => null,
                'days' => null,
                'status' => 'Занят перезвонить',
            ],
            [
                'rang_sort' => 3,
                'new_lead' => 1,
                'contact_time' => null,
                'call_time_condition' => null,
                'call_time' => null,
                'call_count' => 1,
                'days' => null,
                'status' => null,
            ],
            [
                'rang_sort' => 4,
                'new_lead' => 0,
                'contact_time' => null,
                'call_time_condition' => null,
                'call_time' => null,
                'call_count' => 1,
                'days' => 2,
                'status' => 'Недозвон',
            ],
            [
                'rang_sort' => 4,
                'new_lead' => 0,
                'contact_time' => null,
                'call_time_condition' => null,
                'call_time' => null,
                'call_count' => 1,
                'days' => 2,
                'status' => 'Текущий недозвон',
            ],
            [
                'rang_sort' => 3,
                'new_lead' => 1,
                'contact_time' => null,
                'call_time_condition' => '<',
                'call_time' => '13:00',
                'call_count' => 2,
                'days' => null,
                'status' => 'Текущий недозвон',
            ],
            [
                'rang_sort' => 5,
                'new_lead' => 0,
                'contact_time' => null,
                'call_time_condition' => null,
                'call_time' => null,
                'call_count' => 2,
                'days' => 2,
                'status' => 'Недозвон',
            ],
            [
                'rang_sort' => 5,
                'new_lead' => 0,
                'contact_time' => null,
                'call_time_condition' => null,
                'call_time' => null,
                'call_count' => 2,
                'days' => 2,
                'status' => 'Текущий недозвон',
            ],
            [
                'rang_sort' => 3,
                'new_lead' => 1,
                'contact_time' => null,
                'call_time_condition' => '<',
                'call_time' => '15:00',
                'call_count' => 3,
                'days' => null,
                'status' => 'Текущий недозвон',
            ],
            [
                'rang_sort' => 6,
                'new_lead' => 0,
                'contact_time' => null,
                'call_time_condition' => null,
                'call_time' => null,
                'call_count' => 3,
                'days' => 2,
                'status' => 'Недозвон',
            ],
            [
                'rang_sort' => 6,
                'new_lead' => 0,
                'contact_time' => null,
                'call_time_condition' => null,
                'call_time' => null,
                'call_count' => 3,
                'days' => 2,
                'status' => 'Текущий недозвон',
            ],
            [
                'rang_sort' => 7,
                'new_lead' => 0,
                'contact_time' => null,
                'call_time_condition' => null,
                'call_time' => null,
                'call_count' => null,
                'days' => 7,
                'status' => 'Финальный недозвон',
            ],
            [
                'rang_sort' => 7,
                'new_lead' => 0,
                'contact_time' => null,
                'call_time_condition' => null,
                'call_time' => null,
                'call_count' => null,
                'days' => 7,
                'status' => 'Не готов называть паспортные данные',
            ],
        ],
        'pr04' => [
            [
                'rang_sort' => 1, // Порядок сортировки*
                'new_lead' => 0, // Признак нового Лида*
                'contact_time' => '19:00', // Время у контакта
                'call_time_condition' => null, // Условие для времени звонка
                'call_time' => null, // Время звонка
                'call_count' => null, // Кол-во звонков
                'days' => null, // Кол-во дней к сегодняшней дате
                'status' => 'Поздний лид', // "Поздний лид" // Статус звонка*
            ],
            [
                'rang_sort' => 2,
                'new_lead' => 0,
                'contact_time' => null,
                'call_time_condition' => null,
                'call_time' => null,
                'call_count' => null,
                'days' => null,
                'status' => 'Неудобно /Занят ',
            ],
            [
                'rang_sort' => 3,
                'new_lead' => 1,
                'contact_time' => null,
                'call_time_condition' => null,
                'call_time' => null,
                'call_count' => 1,
                'days' => null,
                'status' => null,
            ],
            [
                'rang_sort' => 4,
                'new_lead' => 0,
                'contact_time' => null,
                'call_time_condition' => null,
                'call_time' => null,
                'call_count' => 1,
                'days' => 2,
                'status' => 'Недозвон',
            ],
            [
                'rang_sort' => 4,
                'new_lead' => 0,
                'contact_time' => null,
                'call_time_condition' => null,
                'call_time' => null,
                'call_count' => 1,
                'days' => 2,
                'status' => 'Текущий недозвон',
            ],
            [
                'rang_sort' => 3,
                'new_lead' => 1,
                'contact_time' => null,
                'call_time_condition' => '<',
                'call_time' => '13:00',
                'call_count' => 2,
                'days' => null,
                'status' => 'Текущий недозвон',
            ],
            [
                'rang_sort' => 5,
                'new_lead' => 0,
                'contact_time' => null,
                'call_time_condition' => null,
                'call_time' => null,
                'call_count' => 2,
                'days' => 2,
                'status' => 'Недозвон',
            ],
            [
                'rang_sort' => 5,
                'new_lead' => 0,
                'contact_time' => null,
                'call_time_condition' => null,
                'call_time' => null,
                'call_count' => 2,
                'days' => 2,
                'status' => 'Текущий недозвон',
            ],
            [
                'rang_sort' => 3,
                'new_lead' => 1,
                'contact_time' => null,
                'call_time_condition' => '<',
                'call_time' => '15:00',
                'call_count' => 3,
                'days' => null,
                'status' => 'Текущий недозвон',
            ],
            [
                'rang_sort' => 6,
                'new_lead' => 0,
                'contact_time' => null,
                'call_time_condition' => null,
                'call_time' => null,
                'call_count' => 3,
                'days' => 2,
                'status' => 'Недозвон',
            ],
            [
                'rang_sort' => 6,
                'new_lead' => 0,
                'contact_time' => null,
                'call_time_condition' => null,
                'call_time' => null,
                'call_count' => 3,
                'days' => 2,
                'status' => 'Текущий недозвон',
            ],
            [
                'rang_sort' => 7,
                'new_lead' => 0,
                'contact_time' => null,
                'call_time_condition' => null,
                'call_time' => null,
                'call_count' => null,
                'days' => 7,
                'status' => 'Финальный недозвон',
            ],
            [
                'rang_sort' => 7,
                'new_lead' => 0,
                'contact_time' => null,
                'call_time_condition' => null,
                'call_time' => null,
                'call_count' => null,
                'days' => 7,
                'status' => 'Не готов называть паспортные данные',
            ],
        ],
    ];

    /**
     * Возвращает настройки для запросов.
     *
     * @param $projectsName
     *
     * @return bool
     */
    public function getSettings($projectsName)
    {
        if ($projectsName) {
            $key = array_search($projectsName, $this->projectName);

            if ($key && array_key_exists($key, $this->projectSettings)) {
                return $this->projectSettings[$key];
            } else {
                return false;
            }
        }

        return false;
    }
}
