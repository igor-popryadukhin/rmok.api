<?php

namespace Src\Controller\App;

use DateInterval;
use DatePeriod;
use DateTime;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\NonUniqueResultException;
use Doctrine\ORM\NoResultException;
use Exception;
use LogicException;
use Src\Classes\AbstractController;
use Src\Classes\Functions;
use Src\Classes\Helper;
use Src\Classes\PredisClient;
use Src\DBAL\RoleUseType;
use Src\DBAL\StatsActivityType;
use Src\Entity\ContactHistory;
use Src\Entity\Project;
use Src\Entity\Status;
use Src\Entity\UserGroup;
use Src\Exception\Http\BadRequestException;
use Src\Repository\StatsActivityRepository;
use Src\Security\Open\JWTTokenStorage;
use Src\Security\Voter\ReportVoter;
use Src\Service\Statistic;
use Src\Validator\PropertyValidator\PropertyValidator;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Serializer\Exception\ExceptionInterface;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Class StatisticsController
 *
 * @package Src\Controller\App
 * @Route("/statistics")
 */
class StatisticsController extends AbstractController
{
    /**
     * StatisticsController constructor.
     *
     * @param JWTTokenStorage        $JWTTokenStorage
     * @param EntityManagerInterface $entityManager
     */
    public function __construct(JWTTokenStorage $JWTTokenStorage, EntityManagerInterface $entityManager)
    {
        parent::__construct($JWTTokenStorage);

        // Отключаю глобальные фильтры для всех отчётов.
        // Это позволит выбирать данные удалённых сотрудников и контактов.
        $entityManager->getFilters()->disable("user_is_deleted");
        $entityManager->getFilters()->disable("contact_deleted");
    }

    /**
     * @Route(
     *     path="/pie",
     *     methods={"GET"}
     *     )
     * @param Request           $request
     * @param Statistic         $statistic
     * @param PropertyValidator $propertyValidator
     *
     * @return JsonResponse
     * @throws BadRequestException
     */
    public function pie(
        Request $request,
        Statistic $statistic,
        PropertyValidator $propertyValidator
    ): JsonResponse
    {
        $propertyValidator->validate($request->query->all(), $this->constraints());


        // $dateRange диапазон времени
        $period = Helper::periodOfTheCurrentDay(); // Период текущего дня.
        if ($request->query->has("date_period")) {
            $period = Helper::unixtimeToDatePeriod($request->get("date_period"));
        }

        $contactCreatedAt = null;
        if ($request->query->has("contact_created_at")) {
            $contactCreatedAt = Helper::unixtimeToDatePeriod($request->get("contact_created_at"));
        }

        // модификация параметров реквеста в зависимости от разных условий
        // $this->resolveRequest($request);

        $creatorId = $request->get("creator_id", 0);

        $groupIds = [];
        if ($request->query->has("group_ids")) {
            $groupIds = Functions::explode(",", $request->get("group_ids"), 100, ["trim", "intval"]);
        }

        // Фильтрация по тегам
        $tagIds = [];
        if ($request->query->has("tag_ids")) {
            if (is_array($request->get("tag_ids"))) {
                $tagIds = $request->get("tag_ids", []);
            } else {
                $tagIds = Functions::explode(",", $request->get("tag_ids"), 100, ["trim", "intval"]);
            }
        }

        $statusId = (integer)$request->get("status_id", 0);

        // Только для кабинета оператора. Статусы пользователя из текущего проекта.
        $currentUserProjectId = 0;
        // TODO: ROLE_FIX
//        if ($this->getUser()->getRole()->getUse() === RoleUseType::FOR_CALLS) {
//            if ($this->getUser()->getProject() instanceof Project) {
//                $currentUserProjectId = $this->getUser()->getProject()->getId();
//            }
//        }

        $projectId = (integer)$request->get("project_id", 0) ?? $currentUserProjectId;

        // Данные диаграммы.
        $pie = $statistic->pieCalls([
            "period" => $period,
            "group_ids" => $groupIds,
            "tag_ids" => $tagIds,
            "owner_id" => $creatorId, // По владельцу
            "status_id" => $statusId,
            "project_id" => $projectId,
            "contact_created_at" => $contactCreatedAt,
        ]);

        $pie = array_filter($pie, function ($e) {
            return (boolean)$e["status_result"];
        });

        $pie = array_values($pie);

        $pieLabels = [];
        $pieSeries = [];
        $pieColors = [];
        foreach ($pie as $item) {
            $pieLabels[] = sprintf("%s - %d (%s)", $item["status_result"], (int)$item["total"], $item["project_name"]);
            $pieSeries[] = (int)$item["total"];
            $pieColors[] = $item["status_color"];
        }

        // Нормализация статусов
        $statuses = [];
        foreach ($pie as $item) {
            $exists = false;
          foreach ($statuses as $status) {
              if ($status["id"] == $item["status_id"]) {
                  $exists = true;
                  break;
              }
          }

          if (!$exists) {
              $statuses[] = [
                  "id" => $item["status_id"],
                  "name" => $item["status_result"],
                  "color" => $item["status_color"],
                  "project_name" => $item["project_name"]
              ];
          }
        }

        // Всего клиентов прозвонено
        $totalClients = $statistic->totalCallClients([
            "period" => $period,
            "group_ids" => $groupIds,
            "tag_ids" => $tagIds,
            "owner_id" => $creatorId, // По владельцу
            "status_id" => $statusId,
            "project_id" => $projectId,
            "contact_created_at" => $contactCreatedAt,
        ]);

        return $this->json([
            "total_clients" => $totalClients,    // Всего клиентов
            "pie_chart" => [                     // Круговая диаграмма
                "labels" => $pieLabels,
                "series" => $pieSeries,
                "colors" => $pieColors
            ],
            "statuses" => $statuses,              // Вспомогательные данные для фильтра
            "pie_data" => $pie,                   // Полные данные пирога, могут понадобится для других нужд.
        ]);
    }

    /**
     * @Route(
     *     path="/history",
     *     methods={"GET"}
     *   )
     * @param Request             $request
     * @param Statistic           $statistic
     * @param NormalizerInterface $normalizer
     * @param PropertyValidator   $propertyValidator
     *
     * @return JsonResponse
     * @throws BadRequestException
     * @throws ExceptionInterface
     */
    public function getHistory(
        Request $request,
        Statistic $statistic,
        NormalizerInterface $normalizer,
        PropertyValidator $propertyValidator
    ): JsonResponse
    {
        $propertyValidator->validate($request->query->all(), $this->constraints());

        $period = Helper::periodOfTheCurrentDay(); // Период текущего дня.
        if ($request->query->has("date_period")) {
            $period = Helper::unixtimeToDatePeriod($request->get("date_period"));
        }

        // Сортировка
        $orderBy = [];
        if ($request->query->has("sort_by")) {
            foreach ((array)$request->get("sort_by", []) as $sortBy => $value) {
                switch ($sortBy) {
                    case "contact":
//                        $orderBy["contact.first_name"] = strtoupper($value);
                        $orderBy["contact.last_name"] = strtoupper($value);
//                        $orderBy["contact.middle_name"] = strtoupper($value);
                        break;
                    case "created_at":
                        $orderBy["created_at"] = strtoupper($value);
                        break;
                    case "status":
                        $orderBy["status.name"] = strtoupper($value);
                        break;
                    case "comment":
                        $orderBy["comment"] = strtoupper($value);
                        break;
                    case "call_duration":
                        $orderBy["call_duration_cmp"] = strtoupper($value);
                        break;
                    case "session_duration":
                        $orderBy["session_duration_cmp"] = strtoupper($value);
                        break;
                    case "creator":
                        // $orderBy["creator.last_name"] = strtoupper($value);
                        $orderBy["creator.first_name"] = strtoupper($value);
                        break;
                }
            }
        }

        $contactCreatedAt = null;
        if ($request->query->has("contact_created_at")) {
            $contactCreatedAt = Helper::unixtimeToDatePeriod($request->get("contact_created_at"));
        }

        // модификация параметров реквеста в зависимости от разных условий
        // $this->resolveRequest($request);

        $groupIds = [];
        if ($request->query->has("group_ids")) {
            if (is_array($request->get("group_ids"))) {
                $groupIds = $request->get("group_ids", []);
            } else {
                $groupIds = Functions::explode(",", $request->get("group_ids"), 100, ["trim", "intval"]);
            }
        }

        // Фильтрация по тегам
        $tagIds = [];
        if ($request->query->has("tag_ids")) {
            if (is_array($request->get("tag_ids"))) {
                $tagIds = $request->get("tag_ids", []);
            } else {
                $tagIds = Functions::explode(",", $request->get("tag_ids"), 100, ["trim", "intval"]);
            }
        }

        $creatorId = $request->get("creator_id", 0);
        $statusId = $request->get("status_id", 0);

        // Только для кабинета оператора. Статусы пользователя из текущего проекта.
        $currentUserProjectId = 0;
        // TODO: BUGFIX
//        if ($this->getUser()->getRole()->getUse() === RoleUseType::FOR_CALLS) {
//            if ($this->getUser()->getProject() instanceof Project) {
//                $currentUserProjectId = $this->getUser()->getProject()->getId();
//            }
//        }

        $projectId = (integer)$request->get("project_id", 0) ?? $currentUserProjectId;

        // В зависимости от передаваемого параметра type меняется результат ответа
        // type = 'last' - Результат по последним вызовам
        // type = 'all'	 - Результат по всем вызовам
        if ($request->get("type", "last") === "last") {
            // Поиск исторических данных о звонках в разрезе дат
            // $dateRange обязательный параметр
            // В результате получим массив с двумя ключами count и items
            $contactHistoriesResult = $statistic->lastCalls([
                "period" => $period,
                "group_ids" => $groupIds,
                "tag_ids" => $tagIds,
                "owner_id" => $creatorId, // По владельцу
                "status_id" => $statusId,
                "project_id" => $projectId,
                "order_by" => $orderBy,
                "contact_created_at" => $contactCreatedAt,
                "offset" => $request->get("offset", 0),
                "count" => $request->get("count", 100),
            ]);
        } elseif ($request->get("type", "all") === "all") {

            // Поиск исторических данных о звонках в разрезе дат
            // $dateRange обязательный параметр
            // В результате получим массив с двумя ключами count и items
            $contactHistoriesResult = $statistic->findAllCall([
                "period" => $period,
                "group_ids" => $groupIds,
                "tag_ids" => $tagIds,
                "creator_id" => $creatorId,
                "status_id" => $statusId,
                "project_id" => $projectId,
                "order_by" => $orderBy,
                "contact_created_at" => $contactCreatedAt,
                "offset" => $request->get("offset", 0),
                "count" => $request->get("count", 100),
            ]);
        }

        // Коллекция статистики, набор объектов класса ContactHistory
        $items = new ArrayCollection($contactHistoriesResult->getQuery()->getResult());
        // Исключаю элементы без объекта класса Status
        $items_filtered = $items->filter(function (ContactHistory $element) {
            return $element->getStatus() instanceof Status;
        });

        $statuses = new ArrayCollection(); // Эта коллекция потребуется для фильтра на фронте.

        // Исключаю повторяющиеся элементы.
        /** @var ContactHistory $item */
        foreach (array_values($items_filtered->toArray()) as $item) {
            $status = [
                "status_id" => $item->getStatus()->getId(),
                "status_result" => $item->getStatus()->getName(),
                "status_color" => $item->getStatus()->getGroup()->getColor(),
                "project_name" => $item->getStatus()->getProject() instanceof Project
                    ? $item->getStatus()->getProject()->getName()
                    : 'Без проекта',
            ];

            if (!$statuses->contains($status)) {
                $statuses->add($status);
            }
        }

        // Нормализую данные
        $contactHistoriesNormalized = $normalizer->normalize($items, null, [
            "contact", "status", "owner", "transform"
        ]);

        // TODO: Кеширование подсчёта количества
        if ($request->query->has("offset")) {
            $request->query->remove("offset");
        }
        $countKey = md5(json_encode($request->query->all()) . $this->getUser()->getId());
        if (!PredisClient::getInstance()->exists($countKey)) {
            PredisClient::getInstance()->set($countKey, $contactHistoriesResult->count(), 'EX', 120);
        }

        $contactHistoryCount = PredisClient::getInstance()->get($countKey);

        return $this->json([
            "meta" => [
                "type" => "array",
                "count" => $contactHistoryCount,
                "statuses" => $statuses // Вспомогательные данные для фильтра
            ],
            "data" => $contactHistoriesNormalized
        ]);
    }

    /**
     * @Route(
     *     path="/call-count",
     *     methods={"GET"}
     *   )
     * @param Request   $request
     * @param Statistic $statistic
     *
     * @return JsonResponse
     * @throws Exception
     */
    public function callCount(
        Request $request,
        Statistic $statistic
    ): JsonResponse
    {
        if ($request->query->has("date_period")) {
            $period = Helper::unixtimeToDatePeriod($request->get("date_period"));
        } else {
            $period = Helper::periodOfTheCurrentDay(); // Период текущего дня.
        }

        $user_ids = [];
        if ($request->query->has("user_ids")) {
            $user_ids = Functions::explode(",", $request->get("user_ids"), PHP_INT_MAX, ["trim", "intval"]);
        }

        $group_ids = [];
        if ($request->query->has("group_ids")) {
            $group_ids = Functions::explode(",", $request->get("group_ids"), PHP_INT_MAX, ["trim", "intval"]);
        }

        $project_id = $request->get("project_id", 0);

        $tag_ids = [];
        if ($request->query->has("tag_ids")) {
            $tag_ids_str = $request->get("tag_ids", false);
            if ($tag_ids_str) {
                $tag_ids = Functions::explode(",", $request->get("tag_ids", ""), PHP_INT_MAX, ["trim", "intval"]);
            }
        }

        $contactHistoryResult = $statistic->bars([
            "user_ids" => $user_ids,
            "group_ids" => $group_ids,
            "project_id" => $project_id,
            "tag_ids" => $tag_ids,
            "period" => $period,
        ]);

        // Простенький нормализатор.
        $contactHistoryResult = array_map(function ($item) {
            // Преобразование строкового значение в тип integer
            $item["total"] = (integer)$item["total"];
            return $item;
        }, $contactHistoryResult);

        $contactHistoryResult = array_filter($contactHistoryResult, function ($e) {
            return $e["id"];
        });

        $contactHistoryResult = array_values($contactHistoryResult);

        return $this->json([
            "meta" => [
                "type" => "array"
            ],
            "data" => $contactHistoryResult
        ]);
    }

    /**
     * Статистика активности пользователя
     *
     * @Route(
     *     path="/stats-activity",
     *     methods={"GET"}
     *   )
     * @param Request                 $request
     * @param StatsActivityRepository $statsActivityRepository
     * @param TranslatorInterface     $translator
     *
     * @return JsonResponse
     * @throws Exception
     */
    public function statsActivity(
        Request $request,
        StatsActivityRepository $statsActivityRepository,
        TranslatorInterface $translator
    ): JsonResponse
    {

        // $propertyValidator->validate($request->query->all(), $this->constraints());

        // Преобразование TIMESTAMP в DateTime
        $dateStart = new DateTime();
        $dateEnd = new DateTime();
        switch ($dateString = $request->get("date", "today")) {
            case "today":
            {
                // Сегодня
                $dateStart->setTime(0, 0);
                $dateEnd->setTime(23, 59, 59);
                break;
            }
            case "yesterday":
            {
                // Вчера
                $dateStart->sub(new DateInterval("P1D"));
                $dateStart->setTime(0, 0);
                $dateEnd->sub(new DateInterval("P1D"));
                $dateEnd->setTime(23, 59, 59);
                break;
            }
            case "this_week":
            {
                // Эта неделя
                $dateStart->sub(new DateInterval("P1W"));
                $dateStart->setTime(0, 0);
                $dateEnd->setTime(23, 59, 59);
                break;
            }
            case "last_week":
            {
                // На прошлой неделе
                $dateStart->sub(new DateInterval("P2W"));
                $dateStart->setTime(0, 0);
                $dateEnd->sub(new DateInterval("P1W"));
                $dateEnd->setTime(23, 59, 59);
                break;
            }
            case "month":
            {
                // Месяц
                $dateStart->sub(new DateInterval("P1M"));
                $dateStart->setTime(0, 0);
                $dateEnd->setTime(23, 59, 59);
                break;
            }
            default:
            {
                [$timestampStart, $timestampEnd] = explode(",", $dateString, 2);
                $dateStart->setTimestamp($timestampStart);
                $dateEnd->setTimestamp($timestampEnd);
                $dateEnd->setTime(23, 59, 59);
            }
        }

        if (is_array($request->get("target_users", []))) {
            $target_users = $request->get("target_users", []);
        } else {
            $target_users[] = $request->get("target_users");
        }

        if (is_array($request->get("target_groups", []))) {
            $target_groups = $request->get("target_groups", []);
        } else {
            $target_groups[] = $request->get("target_groups");
        }

        if (is_array($request->get("target_actions", StatsActivityType::toArray()))) {
            $target_actions = $request->get("target_actions", StatsActivityType::toArray());
        } else {
            $target_actions[] = $request->get("target_actions");
        }

        if ($request->get("project_id") != null) {
            $project_id = $request->get("project_id");
        } else {
            $project_id = 0;
        }

        // Опциональный параметр для вывода времени простоя оператора
        $notWorkTimeOptional = $request->query->getBoolean("not_work_time");

        $contactHistoryResult = $statsActivityRepository->getByDatePeriod(
            new DatePeriod($dateStart, new DateInterval('P1D'), $dateEnd),
            $target_users,
            $target_groups,
            $target_actions,
            $project_id
        );

        // Приведение типа
        $collection = new ArrayCollection(array_map(function ($item) {
            // Преобразование строкового значение в тип integer
            $item["seconds"] = (integer)$item["seconds"];
            return $item;
        }, $contactHistoryResult));

        // Итератор
        $collectionIterator = $collection->getIterator();

        // Группировка массива
        $newCollection = []; // Новая коллекция
        while (true) {
            $current = $collectionIterator->current();

            if (is_null($current)) {
                break;
            }

            $found = false;
            // Попытка найти пользователя в новой коллекции
            foreach ($newCollection as $key => $item) {
                if ($item["user_id"] === $current["user_id"]) {
                    $newCollection[$key]["activity"][] = [
                        "title" => $translator->trans($current["type"]),
                        "type" => $current["type"],
                        "seconds" => $current["seconds"],
                        "count_call" => $current["count_call"]
                    ];
                    $found = true; // Пользователь найден и сгруппирован
                }
            }

            // Если на предыдущем не нашли, добавляем текущий элемент
            if (!$found) {
                $type = $current["type"];
                $seconds = $current["seconds"];
                $countCall = $current["count_call"];

                // Удалить ненужные ключи
                unset($current["type"]);
                unset($current["seconds"]);
                unset($current["count_call"]);

                $newCollection[] = array_merge(["activity" => [
                    [
                        "title" => $translator->trans($type),
                        "type" => $type,
                        "seconds" => $seconds,
                        "count_call" => $countCall
                    ]
                ]], $current);
            }

            $collectionIterator->next();
        }

        // Заполнение пустых значений
        foreach ($newCollection as $keyOuter => $itemOuter) {

            // Здесь в цикле я перебираю все типы действий в массиве $newCollection
            foreach (StatsActivityType::toArray() as $type) {
                $found = false;
                foreach ($newCollection[$keyOuter]["activity"] as $keyInner => $itemInner) {
                    if ($newCollection[$keyOuter]["activity"][$keyInner]["type"] == $type) {
                        $found = true;
                    }
                }

                if (!$found) {
                    // Если найти не удалось, заполняю нулевым значением для симметрии
                    // Но только в случае если это действительно требуется
                    if (in_array($type, $target_actions))
                        $newCollection[$keyOuter]["activity"][] = [
                            "type" => $type, // Тип действия
                            "seconds" => 0 // Что-бы график не ломался
                        ];
                }
            }
        }

        $StatsActivityType = StatsActivityType::toArray();

        // Заполняем вычисляемое значение "Несанкционированные перерывы"
        if ($notWorkTimeOptional) {
            $sumCountCall = 0;
            $allSeconds = 0;
            foreach ($newCollection as $keyOuter => $itemOuter) {
                foreach ($newCollection[$keyOuter]["activity"] as $keyInner => $itemInner) {
                    if (array_key_exists("count_call", $itemInner)) {
                        // Сумма всех звонков
                        $sumCountCall += (integer)$itemInner["count_call"];
                        // Сумма всех секунд по типам
                        $allSeconds += (integer)$itemInner["seconds"];
                    }
                }

                $newCollection[$keyOuter]["activity"][] = [
                    "title" => $translator->trans(StatsActivityType::UNAUTHORIZED_INTERRUPTIONS),
                    "type" => StatsActivityType::UNAUTHORIZED_INTERRUPTIONS, // Тип действия
                    "seconds" => (integer)round($allSeconds / $sumCountCall)
                ];

                // Обнуляем счетчик
                $allSeconds = 0;
                $sumCountCall = 0;

//								// Убираем ключ count_call из других типов действий
//								foreach ($newCollection[$keyOuter]["activity"] as $k => $val) {
//										unset($newCollection[$keyOuter]["activity"][$k]["count_call"]);
//								}
            }
            // Добавляем описание в meta
            array_push($StatsActivityType, "unauthorized_interruptions");

        } else {
            foreach ($newCollection as $keyOuter => $itemOuter) {
                foreach ($newCollection[$keyOuter]["activity"] as $k => $val) {
                    unset($newCollection[$keyOuter]["activity"][$k]["count_call"]);
                }
            }
        }

        return $this->json([
            "meta" => [
                "type" => "array",
                // Это все доступные типы действий
                "types" => array_map(function ($e) use ($translator) {
                    return [
                        "title" => $translator->trans($e),
                        "type" => $e
                    ];
                }, $StatsActivityType)
            ],
            "data" => $newCollection
        ]);
    }

    /**
     * Статистика несанкционированные перерывы
     *
     * @Route(
     *     path="/unauthorized-breaks",
     *     methods={"GET"}
     *   )
     * @param Request $request
     * @param StatsActivityRepository $statsActivityRepository
     * @param TranslatorInterface $translator
     *
     * @param EntityManagerInterface $em
     * @return JsonResponse
     * @throws Exception
     */
    public function unauthorizedBreaks(
        Request $request,
        StatsActivityRepository $statsActivityRepository,
        TranslatorInterface $translator
    ): JsonResponse
    {

        // $propertyValidator->validate($request->query->all(), $this->constraints());

        // Преобразование TIMESTAMP в DateTime
        $dateStart = new DateTime();
        $dateEnd = new DateTime();
        switch ($dateString = $request->get("date", "today")) {
            case "today":
                {
                    // Сегодня
                    $dateStart->setTime(0, 0);
                    $dateEnd->setTime(23, 59, 59);
                    break;
                }
            case "yesterday":
                {
                    // Вчера
                    $dateStart->sub(new DateInterval("P1D"));
                    $dateStart->setTime(0, 0);
                    $dateEnd->sub(new DateInterval("P1D"));
                    $dateEnd->setTime(23, 59, 59);
                    break;
                }
            case "this_week":
                {
                    // Эта неделя
                    $dateStart->sub(new DateInterval("P1W"));
                    $dateStart->setTime(0, 0);
                    $dateEnd->setTime(23, 59, 59);
                    break;
                }
            case "last_week":
                {
                    // На прошлой неделе
                    $dateStart->sub(new DateInterval("P2W"));
                    $dateStart->setTime(0, 0);
                    $dateEnd->sub(new DateInterval("P1W"));
                    $dateEnd->setTime(23, 59, 59);
                    break;
                }
            case "month":
                {
                    // Месяц
                    $dateStart->sub(new DateInterval("P1M"));
                    $dateStart->setTime(0, 0);
                    $dateEnd->setTime(23, 59, 59);
                    break;
                }
            default:
                {
                    [$timestampStart, $timestampEnd] = explode(",", $dateString, 2);
                    $dateStart->setTimestamp($timestampStart);
                    $dateEnd->setTimestamp($timestampEnd);
                    $dateEnd->setTime(23, 59, 59);
                }
        }

        if (is_array($request->get("target_users", []))) {
            $target_users = $request->get("target_users", []);
        } else {
            $target_users[] = $request->get("target_users");
        }

        if (is_array($request->get("target_groups", []))) {
            $target_groups = $request->get("target_groups", []);
        } else {
            $target_groups[] = $request->get("target_groups");
        }

        if (is_array($request->get("target_actions", StatsActivityType::toArray()))) {
            $target_actions = $request->get("target_actions", StatsActivityType::toArray());
        } else {
            $target_actions[] = $request->get("target_actions");
        }

        if ($request->get("project_id") != null) {
            $project_id = $request->get("project_id");
        } else {
            $project_id = 0;
        }

        // Опциональный параметр для вывода времени простоя оператора
        $notWorkTimeOptional = $request->query->getBoolean("not_work_time");

        $unauthorizedBreaksResult = $statsActivityRepository->getUnauthorizedByDatePeriod(
            new DatePeriod($dateStart, new DateInterval('P1D'), $dateEnd),
            $target_users,
            $target_groups,
            $target_actions,
            $project_id
        );
        $unauthorizedBreaks = [];

        foreach ($unauthorizedBreaksResult as $userBreak) {

            $seconds = (integer)$userBreak["unauthorized_seconds"];

            if (!isset($unauthorizedBreaks[ $userBreak["user_id"] ])) {
                $unauthorizedBreaks[ $userBreak["user_id"] ] = 0;
            }
            if ($seconds > 0) {
                $unauthorizedBreaks[ $userBreak["user_id"] ] += $seconds;
            }

        }

        $contactHistoryResult = $statsActivityRepository->getByDatePeriod(
            new DatePeriod($dateStart, new DateInterval('P1D'), $dateEnd),
            $target_users,
            $target_groups,
            $target_actions,
            $project_id
        );

        // Приведение типа
        $collection = new ArrayCollection(array_map(function ($item) use ($unauthorizedBreaks) {

            // Преобразование строкового значение в тип integer
            $item["seconds"] = (integer)$item["seconds"];
            $item["unauthorized_seconds"] = (integer)@$unauthorizedBreaks[$item["user_id"]]; //(integer)$item["unauthorized_seconds"];

            return $item;
        }, $contactHistoryResult));

        // Итератор
        $collectionIterator = $collection->getIterator();

        // Группировка массива
        $newCollection = []; // Новая коллекция
        while (true) {
            $current = $collectionIterator->current();

            if (is_null($current)) {
                break;
            }

            $found = false;
            // Попытка найти пользователя в новой коллекции
            foreach ($newCollection as $key => $item) {
                if ($item["user_id"] === $current["user_id"]) {
                    $newCollection[$key]["activity"][] = [
                        "title" => $translator->trans($current["type"]),
                        "type" => $current["type"],
                        "seconds" => $current["seconds"],
                        "unauthorized_seconds" => $current["unauthorized_seconds"],
                        "count_call" => $current["count_call"]
                    ];
                    $found = true; // Пользователь найден и сгруппирован

                }
            }

            // Если на предыдущем не нашли, добавляем текущий элемент
            if (!$found) {
                $type = $current["type"];
                $seconds = $current["seconds"];
                $unauthorized_seconds = $current["unauthorized_seconds"];
                $countCall = $current["count_call"];

                // Удалить ненужные ключи
                unset($current["type"]);
                unset($current["seconds"]);
                unset($current["unauthorized_seconds"]);
                unset($current["count_call"]);

                $newCollection[] = array_merge(["activity" => [
                    [
                        "title" => $translator->trans($type),
                        "type" => $type,
                        "seconds" => $seconds,
                        "unauthorized_seconds" => $unauthorized_seconds,
                        "count_call" => $countCall
                    ]
                ]], $current);


            }

            $collectionIterator->next();
        }

        // Заполнение пустых значений
        foreach ($newCollection as $keyOuter => $itemOuter) {

            // Здесь в цикле я перебираю все типы действий в массиве $newCollection
            foreach (StatsActivityType::toArray() as $type) {
                $found = false;
                foreach ($newCollection[$keyOuter]["activity"] as $keyInner => $itemInner) {
                    if ($newCollection[$keyOuter]["activity"][$keyInner]["type"] == $type) {
                        $found = true;
                    }
                }

                if (!$found) {
                    // Если найти не удалось, заполняю нулевым значением для симметрии
                    // Но только в случае если это действительно требуется
                    if (in_array($type, $target_actions))
                        $newCollection[$keyOuter]["activity"][] = [
                            "type" => $type, // Тип действия
                            "seconds" => 0, // Что-бы график не ломался
                            "unauthorized_seconds" => 0 // Что-бы график не ломался
                        ];
                }
            }
        }

        $StatsActivityType = StatsActivityType::toArray();

        // Заполняем вычисляемое значение "Несанкционированные перерывы"
        if ($notWorkTimeOptional) {
            $sumCountCall = 0;
            $allSeconds = 0;
            $unauthorizedSeconds = 0;
            foreach ($newCollection as $keyOuter => $itemOuter) {
                foreach ($newCollection[$keyOuter]["activity"] as $keyInner => $itemInner) {
                    if (array_key_exists("count_call", $itemInner)) {
                        // Сумма всех звонков
                        $sumCountCall += (integer)$itemInner["count_call"];
                        // Сумма всех секунд по типам
                        $allSeconds += (integer)$itemInner["seconds"];
                        $unauthorizedSeconds += (integer)$itemInner["unauthorized_seconds"];
                    }
                }

                $newCollection[$keyOuter]["activity"][] = [
                    "title" => $translator->trans(StatsActivityType::UNAUTHORIZED_INTERRUPTIONS),
                    "type" => StatsActivityType::UNAUTHORIZED_INTERRUPTIONS, // Тип действия
                    "seconds" => (integer)round($allSeconds / $sumCountCall),
                    "unauthorized_seconds" => 0//(integer)round($unauthorizedSeconds / $sumCountCall),

                ];

                // Обнуляем счетчик
                $allSeconds = 0;
                $sumCountCall = 0;

//								// Убираем ключ count_call из других типов действий
//								foreach ($newCollection[$keyOuter]["activity"] as $k => $val) {
//										unset($newCollection[$keyOuter]["activity"][$k]["count_call"]);
//								}
            }
            // Добавляем описание в meta
            array_push($StatsActivityType, "unauthorized_interruptions");

        } else {
            foreach ($newCollection as $keyOuter => $itemOuter) {

                $prevDiff = 0;
                foreach ($newCollection[$keyOuter]["activity"] as $k => $val) {

                    if($k == 0) {
                        $prevDiff .= $newCollection[$keyOuter]["activity"][$k]["unauthorized_seconds"];
                    }

                    unset($newCollection[$keyOuter]["activity"][$k]["count_call"]);
                }

                $newCollection[$keyOuter]["activity"][] = [
                    "title" => 'unauthorized_breaks',
                    "type" => 'unauthorized_breaks', // Тип действия
                    "seconds" => $prevDiff
                ];
            }
            // Добавляем описание в meta
            array_push($StatsActivityType, "unauthorized_breaks");
        }

        return $this->json([
            "meta" => [
                "type" => "array",
                // Это все доступные типы действий
                "types" => array_map(function ($e) use ($translator) {
                    return [
                        "title" => $translator->trans($e),
                        "type" => $e
                    ];
                }, $StatsActivityType)
            ],
            "data" => $newCollection
        ]);
    }

    /**
     * Количество совершённых звонков
     *
     * @Route(
     *     path="/total-calls",
     *     methods={"GET"}
     *   )
     * @param Request   $request
     * @param Statistic $statistic
     *
     * @return JsonResponse
     * @throws NoResultException
     * @throws NonUniqueResultException
     */
    public function totalCalls(
        Request $request,
        Statistic $statistic
    ): JsonResponse
    {
        $tag_ids = [];
        if ($request->query->has("tag_ids")) {
            $tag_ids_str = $request->get("tag_ids", false);
            if ($tag_ids_str) {
                $tag_ids = Functions::explode(",", $tag_ids_str, PHP_INT_MAX, ["trim", "intval"]);
            }
        }

        if ($request->query->has("date_period")) {
            $period = Helper::unixtimeToDatePeriod($request->get("date_period"));
        } else {
            $period = Helper::periodOfTheCurrentDay();
        }

        $contactCreatedAt = null;
        if ($request->query->has("contact_created_at")) {
            $contactCreatedAt = $request->get("contact_created_at", false);
            if ($contactCreatedAt) {
                $contactCreatedAt = Helper::unixtimeToDatePeriod($contactCreatedAt);
            }
        }

        $groupIds = [];
        if ($request->query->has("group_ids")) {
            $groupIds = Functions::explode(",", $request->get("group_ids"), 100, ["trim", "intval"]);
        }


        $creatorId = $request->get("creator_id", 0);
        // TODO: ROLE_FIX
//        if ($this->getUser()->getRole()->getUse() === RoleUseType::FOR_CALLS) {
//            $creatorId = $this->getUser()->getId();
//        }

        $statusId = (integer)$request->get("status_id", 0);
        $projectId = (integer)$request->get("project_id", 0);


        return $this->json([
            "count" => $statistic->totalCallsCount([
                "period" => $period,
                "group_ids" => $groupIds,
                "tag_ids" => $tag_ids,
                "owner_id" => $creatorId, // По владельцу
                "status_id" => $statusId,
                "project_id" => $projectId,
                "contact_created_at" => $contactCreatedAt,
            ])
        ]);
    }

    /**
     * Схема для проверки параметров запроса
     * Опциональные параметры
     *
     * @return Assert\Optional[][]
     */
    private function constraints(): array
    {
        return [
            "sort_by" => [
                new Assert\Optional([
                    "constraints" => []
                ])
            ],
            "owner_id" => [
                new Assert\Optional([
                    "constraints" => [
                        new Assert\PositiveOrZero()
                    ]
                ])
            ],
            "creator_id" => [
                new Assert\Optional([
                    "constraints" => [
                        new Assert\PositiveOrZero()
                    ]
                ])
            ],
            "project_id" => [
                new Assert\Optional([
                    "constraints" => [
                        new Assert\PositiveOrZero()
                    ]
                ])
            ],
            "group_ids" => [
                new Assert\Optional()
            ],
            "tag_ids" => [
                new Assert\Optional()
            ],
            "contact_created_at" => [
                new Assert\Optional([
                    "constraints" => [
                        new Assert\Positive()
                    ]
                ])
            ],
            "status_id" => [
                new Assert\Optional([
                    "constraints" => [
                        new Assert\Positive()
                    ]
                ])
            ],
            "date_period" => [
                new Assert\Optional([
                    "constraints" => [
                        new Assert\Callback([
                            "callback" => function ($object, ExecutionContextInterface $context) {

                                if (preg_match("/\d+,\d+$/s", $object) == 1) {
                                    return;
                                } else if (preg_match("/\d+$/s", $object) == 1) {
                                    return;
                                }

                                $context
                                    ->buildViolation("Invalid parameter value, only allowed: params")
                                    ->setParameter("params", "\d+,\d+|\d+ pattern")
                                    ->addViolation();
                            }
                        ])
                    ]
                ])
            ],
            "type" => [
                new Assert\Optional([
                    "constraints" => [
                        new Assert\Choice([
                            "choices" => ["all", "last"],
                            "multiple" => false
                        ])
                    ]
                ])
            ],
            "offset" => [
                new Assert\Optional([
                    "constraints" => [
                        new Assert\PositiveOrZero()
                    ]
                ])
            ],
            "count" => [
                new Assert\Optional([
                    "constraints" => [
                        new Assert\Positive()
                    ]
                ])
            ]
        ];
    }

    /**
     * Данный метод валидирует и модифицирует входящие group_id и owner_id в зависимости от разрешений пользователя
     *
     * @param Request $request
     *
     */
    private function resolveRequest(Request $request): void
    {
        $params = $request->query->all(); // используем 'request' а не 'query' т.к. 'query' достаёт параметы из URL'a а не из тела запроса (в нашем случае JSON)


        $creatorId = $params['creator_id'] ?? 0; // предполагаем что пользователь обладает всеми правами и может получить отчёт по произвольному owner_id, если это не так ниже ограничиваем это значение

        if ($this->getUser()->getRole()->getUse() === RoleUseType::FOR_ADMINISTRATION) {
            if ($this->isGranted(ReportVoter::VIEW_ANY_GROUP, new ContactHistory())) { // NOTE: a fake empty ContactHistory entity just to pass the call of ReportVoter::supports() method
                $groupId = isset($params['group_id']) ? $params['group_id'] : 0; // позволяем запросить по любому значению group_id (если задан, разумеется)
            } else {
                $groupId = 0;
                if ($this->getUser()->getGroup() instanceof UserGroup) {
                    $groupId = $this->getUser()->getGroup()->getId(); // если нет пермишена на запрос отчёта по произваольной group_id то разрешаем запрашивать любые отчёты только В СВОЕЙ группе
                }
            }

            // TODO: ROLE_FIX
        } else if ($this->getUser()->getRole()->getUse() === RoleUseType::FOR_CALLS) {
            $groupId = 0; // Оператор не имеет право влиять на параметр $groupId
            $creatorId = $this->getUser()->getId(); // Оператор видит только свои отчёты
        } else {
            throw new LogicException(sprintf("Не удаётся обработать тип роли, доступные варианты [%s]", join(", ", RoleUseType::toArray())));
        }
        // устанавливаем значения
        $params['creator_id'] = $creatorId;
        // $params['group_id'] = $groupId;


        /* раздел для модификации остальных параметров */
        /* реализовать при необходимости */

        $request->query->replace($params);
    }
}
