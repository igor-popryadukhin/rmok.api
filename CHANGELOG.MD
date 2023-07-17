# Changelog
Все заметные изменения в этом проекте будут задокументированы в этом файле.

Формат основан на [Keep a Changelog](https://keepachangelog.com/ru/1.0.0/),
и этот проект придерживается [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Неизданный]

### Исправлено
- При изменении предыдущего статуса/результата не изменять статус последнего звонка.



## [v2.0.2] - 2021-09-14

### Исправлено
- Запретить проходить по прямой ссылке ОП не своего контакта (только для ОП).
- Передача контактов работает через раз.
- Фильтр нет задач работает неверно!

### Удалено
- Функция изменения даты создания контакта при передаче.

## [v2.0.1] - 2021-08-08

### Исправлено
- Исправлена статистика по последним вызовам.
- Исправлен уровень доступа для руководителя группы.

## [v1.1.4] - 2021-07-23

### Добавлено
- Сделать очередность падения лидов к операторам в интерфейс только для клиента Робот Карл.

### Исправлено
- Прочие исправления и оптимизация.


## [v1.1.3] - 2021-07-16

### Добавлено
- Оценка качества связи.
- Логирование ошибок SIP.
- Изменить механизм передачи контактов.
- Сделать для профиля интеграции, возможность включить/выключить активность.

### Удалено
- Убрать из логирования.
    - Получение количества задач.
    - Получение задачи.
    - Получение ЛИДА.
    - Получение списка статусов.
    - Статистика по всем вызовам.
    - Статистика по последним вызовам.
    - Запрос круговой диаграммы.
    - Получение пользователя по ID.
    - Получение графика работы.
    - Установка статуса задачи.
    - Получение задачи по ID.
    - Получение количества задач.
    - Активировать систему (это что?).
    - Получение статуса по ID.
    - Получение роли по ID.
    - Получение истории контактов.
    - Получение тегов.
    - Получение списка стран.
    - Поиск группы.
    - Получение списка пользователей.
    - Получение всех статусов.
    - Статистика несанкционированных перерывов.
    - Статистика по занятости сотрудников.
    - Статистика по количеству вызовов.
    - Получить свои проект.

## [v1.1.0] - 2021-06-24

### Добавлено
- Расписание режима работы операторов.

### Исправлено
- Исправить уровень доступа к данным (контакт листа).
- Исправить прослушивание записи разговоров.
- Алгоритм поиска контактов.
- Алгоритм поиска пользователей.

## [v1.0.7] - 2021-06-10

### Добавлено
- Фильтрация контактов по группам.
- Фильтр есть задачи.

### Исправлено
- Исправить статистику "несанкционированные перерывы".
- Теги некорректно переназначаются.
- Фильтр не фильтрует.

## [v1.0.6] - 2021-06-03

### Добавлено
- Адаптивное распознавание ФИО при импорте.
- Профилировщик.

### Исправлено
- Исправить статистику "несанкционированные перерывы".
- Сортировка по клиенту по дате по ФИО в отчёте.
- В статистике по "последним вызовам" не все статусы в фильтре.
- Пункт меню без перевода (редактирование роли).
- Нет возможности переназначения ответственного по группе.

## [v1.0.5] - 2021-05-27

## Добавлено
- Выборка контактов без тегов.
- Фильтрация по нескольким статусам.
- Работа оператора с переданными контактами.
- Вход оператора и выбор проекта.

## Исправлено
- Не сохраняется история вызовов. Передача контактов внутри проекта.
- При создании проекта, статусам не назначался проект.


## [v1.0.4] - 2021-05-20

### Добавлено
- Фильтрация по тегам в статистике: По последним вызовам, по всем вызовам, по количеству вызовов [@igorpopryadukhin](https://gitlab.com/igorpopryadukhin).
- Фильтрация по статусам в списке контактов. [@igorpopryadukhin](https://gitlab.com/igorpopryadukhin).

## [v1.0.3] - 2021-05-17

### Добавлено
- Контроллер `App\Controller\App\ContactImportController` для импорта контактов из файла в формате xlsx [@ruslan.saipov](https://gitlab.com/ruslan.saipov).
- Контроллер `App\Controller\App\ContactExportController` для экспорта контактов в формате xlsx (csv) [@ruslan.saipov](https://gitlab.com/ruslan.saipov).
- Исключение `App\Exception\Http\MimeTypeException` для ошибок в импортируемых файлах [@ruslan.saipov](https://gitlab.com/ruslan.saipov).
- Сервис `App\Service\ExportService` для экспорта файлов в формате xlsx (csv)  [@ruslan.saipov](https://gitlab.com/ruslan.saipov).
- Свойство `\App\Entity\Contact::$last_status` отражающее фактически последний статус [@igorpopryadukhin](https://gitlab.com/igorpopryadukhin).
- Полнотекстовый поиск контактов [@igorpopryadukhin](https://gitlab.com/igorpopryadukhin).
- Установка тегов для контактов [@ruslan.saipov](https://gitlab.com/ruslan.saipov).
- Добавлено новое свойство `\App\Entity\ContactHistory::$creator` отражающее создателя истории [@igorpopryadukhin](https://gitlab.com/igorpopryadukhin).
- Добавлен Exercise/HTMLPurifierBundle для санации XSS при работе с WYSIWYG [@ruslan.saipov](https://gitlab.com/ruslan.saipov).
- Независимый метод для получения количества совершённых звонков [@igorpopryadukhin](https://gitlab.com/igorpopryadukhin).
- Content-Disposition attachment; filename="filename" для того, что бы браузер открывал диалог "сохранить файл как" [@igorpopryadukhin](https://gitlab.com/igorpopryadukhin).

### Изменено
- В Методе контроллера `\App\Controller\App\ContactExportController::exportContacts` изменён механизм поиска целевых контактов [@igorpopryadukhin](https://gitlab.com/igorpopryadukhin).
- В Методе репозитория `\App\Repository\ContactRepository::getContactsToExport` изменён механизм фильтрации [@igorpopryadukhin](https://gitlab.com/igorpopryadukhin).
- В Сущности `App\Entity\User` добавлено поле `?DateTime $last_login` [@ruslan.saipov](https://gitlab.com/ruslan.saipov).
- В Методе контроллера `App\Controller\App\AccountController::authorization` добавлено запись в БД времени входа [@ruslan.saipov](https://gitlab.com/ruslan.saipov).
- В Нормализаторе `App\Normalizer\UserNormalizer` добавлен ключ "last_login" [@ruslan.saipov](https://gitlab.com/ruslan.saipov).
- В Сущности `App\Entity\Project` добавлено поле `?string $scenario` [@ruslan.saipov](https://gitlab.com/ruslan.saipov).
- В `App\Controller\App\ProjectController`, `App\Normalizer\ProjectNormalizer`, `App\Validator\PropertyValidator\Constraints\ProjectScheme`
  добавленные изменения для работы с полем `?string $scenario` [@ruslan.saipov](https://gitlab.com/ruslan.saipov).

### Исправлено
- Ошибка при формировании статистики по последним вызовам [@igorpopryadukhin](https://gitlab.com/igorpopryadukhin).
- Ошибка при фильтрации контактов [@igorpopryadukhin](https://gitlab.com/igorpopryadukhin).
- Автоматизированная установка временной зоны пользователя [@igorpopryadukhin](https://gitlab.com/igorpopryadukhin).
- Ошибка при получении количества прозвоненных клиентов [@igorpopryadukhin](https://gitlab.com/igorpopryadukhin).
- Повторное выполнение "автозадач", при изменении истории [@igorpopryadukhin](https://gitlab.com/igorpopryadukhin).
- Ошибка при фильтрации пользователя по проектам [@igorpopryadukhin](https://gitlab.com/igorpopryadukhin).

## [v1.0.2] - 2021-04-20

### Добавлено
- Сущность `\App\Entity\StatsActivity` для учёта активности пользователя [@igorpopryadukhin](https://gitlab.com/igorpopryadukhin).
- Репозиторий `\App\Repository\StatisticManagerEmploymentRepository` для сущности `\App\Entity\StatsActivity` [@igorpopryadukhin](https://gitlab.com/igorpopryadukhin).
- Тип данных `\App\DBAL\StatsActivityType` для сущности `\App\Entity\StatsActivity` [@igorpopryadukhin](https://gitlab.com/igorpopryadukhin).
- Добавлен слушатель `\App\Listeners\UserStatsActivityListener` для измерения времени прибывания на перерыве [@igorpopryadukhin](https://gitlab.com/igorpopryadukhin).
- Новый тип данных `\App\DBAL\StatsActivityType::COFFEE_BREAK`, время прибывания на перерыве [@igorpopryadukhin](https://gitlab.com/igorpopryadukhin).
- Перевод некоторых фраз [@igorpopryadukhin](https://gitlab.com/igorpopryadukhin). 
- Метод получения статистики занятости пользователя `\App\Repository\StatisticManagerEmploymentRepository::getByDatePeriod` [@igorpopryadukhin](https://gitlab.com/igorpopryadukhin). 
- API метод `GET /reports/stats-activity HTTP/1.1` [@igorpopryadukhin](https://gitlab.com/igorpopryadukhin). 
- UTCDateTimeType который даст гарантии что в базу данных дата будет записана в UTC [@igorpopryadukhin](https://gitlab.com/igorpopryadukhin). 

### Изменено
- `\App\Listeners\ContactHistoryListener` добавлено 2 метода для сохранения статистики активности [@igorpopryadukhin](https://gitlab.com/igorpopryadukhin).
- Ноябрь 2018 г. Изменения в .env и способы обновления [@igorpopryadukhin](https://gitlab.com/igorpopryadukhin).

### Исправлено
- Неверный учёт времени прослушивания гудков [@igorpopryadukhin](https://gitlab.com/igorpopryadukhin).
- Неверное получение количества контактов если использовался фильтр по наличию или отсутствию задач [@igorpopryadukhin](https://gitlab.com/igorpopryadukhin).
- Не удалять дату и время последнего звонка при передаче контакта [@igorpopryadukhin](https://gitlab.com/igorpopryadukhin).
- При создании записи истории звонка, в качестве владельца использовать текущего пользователя [@igorpopryadukhin](https://gitlab.com/igorpopryadukhin).
- При передаче контактов из проекта в проект обнулять дату последнего прозвона [@igorpopryadukhin](https://gitlab.com/igorpopryadukhin).
- При создании задачи с типом 'Позвонить' устанавливать текущий проект контакта, для которого создаётся задача [@igorpopryadukhin](https://gitlab.com/igorpopryadukhin).

## [v1.0.1] - 2021-03-17

### Добавлено
- [Избирательный подход для проверки прав пользователей](https://gitlab.com/iprus74/rmok/-/issues/32).
- Метод удаления пользователя системы.
- Новый `DevToolVoter.php` некоторые разрешения для разработчика.
- Возможность просмотра количества контактов у пользователя (статическое значение).
- Консольная команда `user:contact:calculate-count` для выполнения подсчёта контактов.
- Метод получения задачи используя идентификатор `HTTP: GET /tasks/1`.
- Метод удаления задач используя идентификатор `HTTP: DELETE /tasks/1,2,3,4,...` удалить сразу несколько или `HTTP: DELETE /tasks/1` только одну задачу.
- Кастомный нормализатор `App\Normalizer\TaskNormalizer` для сущности `App\Entity\Task`.
- Кастомный нормализатор `App\Normalizer\OrganizationNormalizer` для сущности `App\Entity\Organization`.
- Добавил методы в `App\Entity\User::delete`, `App\Entity\Contact::delete`
- Добавил свойство `App\Entity\User::$deleted_at` для определения факта удаления пользователя

## Исправлено
- Ошибки в валидаторе `PropertyValidator`.
- Каскадное удаление контакта и его номеров (история контакта не удаляется).
- Исключить удаленных (с флагом is_locked) пользователей из выборки.
- Фильтр `App\SQLFilter\UserIsDeletedFilter.php:31` `return sprintf('%s.deleted_at IS NULL', $targetTableAlias);`

## Изменено
- В сущности `App\Entity\Task` переименовано свойство `с $task->user в $task->performer`.
- Конфигурацию `orm.filters` с `config\app\packages\doctrine.yaml` перенёс в общую конфигурации в `config\common\packages\doctrine.yaml` теперь она доступна для всех ядер.
- Переименовал `App\Entity\UserIsLockedFilterableInterface.php` в `App\Entity\UserIsDeletedFilterableInterface.php`

## [0.0.1] - 2021-01-26

### Добавлено
- CLI команда для создания нового пользователя
- Дополнительное ядро, см. [Symfony Applications with Multiple Kernels](https://symfony.com/doc/current/configuration/multiple_kernels.html)
- Метод API `HTTP: POST /operators/free` для получения свободных операторов
- Возможность установки статус для оператора `available | do_not_disturb | coffee_break`
- Универсальный валидатор, на основе стандартного валидатора [Validation](https://symfony.com/doc/current/validation.html)

### Изменено
- Изменение структуры хранения телефонных номеров организации (не контакт листа).
- В некоторых методах изменена схема ответа сервера.

### Исправлено
- Исправлены основные ошибки.
- Исправлены ошибки при создании нового пользователя.
- Оптимизация метода обновления информации об организации.
- Ошибки валидации запросов.


## [development] - 23.10.2020

### Добавлено
- Библиотеки для валидирования
    - doctrine/annotations
    - symfony/validator 
- Контроллер для групп **GroupController**
- Контроллер для организаций **OrganizationController**
- Контроллер для ролей **RoleController**
- Методы API:
    - Пользователи
        - Поиск
        - Добавление
        - Обновление
    - Группы
        - Поиск
        - Добавление
        - Обновление
        - Удаление
    - Роли
        - Получить список ролей.
        - Получить роль по идентификатору.
    - Организации
        - Поиск организаций.
        - Добавить организацию.
        - Удалить организацию.
        - Получить теги всех организаций. (У всех организации общие теги)


## [development] - 16.10.2020

### Добавлено
- Методы API:
    - Конфигурация для BPX (АТС)

### Изменено
- Переименован контроллер **AuthorizationController** на **AccountController**


## [development] - 15.10.2020

### Добавлено
- Методы API:
    - Удаление контакта.
- Первый тест для контроллера контактов, ура!


## [development] - 12.10.2020

### Добавлено
- Методы API:
    - Получить список пользователей.
    - Запись истории звонка.


## [development] - 07.10.2020

### Добавлено
- Библиотеки ramsey/uuid and ramsey/uuid-doctrine для генерации идентификаторов


## [development] - 05.10.2020
Существенный вклад в безопасность и возможность разделять права.

### Добавлено
- Аутентификатор.
- Избиратели.

## [development] - 04.10.2020

### Изменено
- Схема ответа списка контактов, теперь возвращается информация об операторе.


## [development] - 03.10.2020

### Добавлено
- Сущности:
    - Регион.
    - Город.
    - Тип контакта.
- Репозитории для соответствующих  сущностей.
- Приспособления.
- Получить список контактов.
- Получить контакт по идентификатору.


## [development] - 01.10.2020

### Изменено
- Стратегия сериализации объекта camelCase to snake_case


## [development] - 30.09.2020

### Добавлено
- HTTP Метод авторизации.


## [development] - 26.09.2020

### Добавлено
- Классы исключений для того что бы можно было иметь единую схему ответа ошибки.
- Обработчик исключений на уровне ядра приложения.


## [development] - 25.09.2020

### Добавлено
- Сущности:
    - Контакт.
    - Адрес электронной почты для контакта.
    - Телефон для контакта.
    - История для контакта.
    - Оператор.
    - Группа для оператора.
    - Проект.
    - Задача.

- Соответственно добавлены репозитории для сущностей.