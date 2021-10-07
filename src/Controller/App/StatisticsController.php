<?php

namespace Src\Controller\App;

use DateInterval;
use DatePeriod;
use DateTime;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\ORM\EntityManagerInterface;
use Exception;
use Src\Classes\AbstractController;
use Src\Classes\Functions;
use Src\Classes\Helper;
use Src\Component\CommandBus\CommandBus;
use Src\Component\CommandBus\Input\Input;
use Src\DBAL\StatsActivityType;
use Src\Entity as Entity;
use Src\Exception\Http as Http;
use Src\Repository\StatsActivityRepository;
use Src\Security\Open\JWTTokenStorage;
use Src\Service\Statistic;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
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
        $entityManager->getFilters()->disable("project_is_deleted");
        $entityManager->getFilters()->disable("user_is_deleted");
        $entityManager->getFilters()->disable("contact_is_deleted");
    }

    /**
     * Статистика по последним вызовам.
     * Типы запрашиваемой статистики:
     * ***********************************************
     * - pie         - круговая диаграмма звонков.
     * - total-calls - количество совершённых звонков
     * - history     - история последних звонков.
     * ***********************************************
     *
     * @Route(
     *     path="/recent-calls/{type}",
     *     requirements={"type": "[a-z-_0-9]+"},
     *     methods={"GET"}
     *     )
     * @param string                               $type
     * @param Request                              $request
     * @param \Src\Component\CommandBus\CommandBus $commandBus
     *
     * @return JsonResponse
     * @throws \Src\Exception\Http\ForbiddenException
     * @throws \Src\Exception\Http\NotFoundException
     */
    public function recentCalls(
        string $type,
        Request $request,
        CommandBus $commandBus
    ): JsonResponse
    {
        set_time_limit(180);
        $input = new Input();

        if ($this->isGranted("ROLE_ADMIN") || $this->isGranted("ROLE_RCC")) {
            // Если администратор или руководитель КЦ

            $input->setParameters($request->query->all());
        } else if ($this->isGranted("ROLE_TEAM_LEADER"))  {
            // Если только руководитель группы

            if (!$this->getUser()->getGroup() instanceof Entity\UserGroup) {
                throw new Http\ForbiddenException("To access the list, you need to join the group.");
            }

            $input->setParameters($request->query->all());

            // Переопределяю user_group_id = <id группы текущего пользователя>
            $input->setParameter("user_group_id", $this->getUser()->getGroup()->getId());
        } else {
            // Если только оператор

            if (!$this->getUser()->getProject() instanceof Entity\Project) {
                throw new Http\ForbiddenException("Требуется установить проект.");
            }

            $input->setParameters($request->query->all());

            // Переопределяю owner_id = <id текущего пользователя>
            $input->setParameter("owner_id",  $this->getUser()->getId());
        }

        // Доступные типы статистики.
        $commandsAvailable = [
            "pie" => "StatisticRecentCallPie",
            "history" => "StatisticRecentCallHistory",
            "total-calls" => "StatisticTotalCalls"
        ];

        if (!key_exists($type, $commandsAvailable)) {
            throw new Http\NotFoundException("The requested statistics type is not available.");
        }

        return $this->json($commandBus
            ->get($commandsAvailable[$type])
            ->setup($input)
            ->handle()
            ->getData());
    }

    /**
     * Статистика по всем вызовам.
     *
     * @Route(
     *     path="/all-calls",
     *     methods={"GET"}
     *     )
     * @param Request                              $request
     * @param \Src\Component\CommandBus\CommandBus $commandBus
     *
     * @return JsonResponse
     * @throws \Src\Exception\Http\ForbiddenException
     */
    public function allCalls(
        Request $request,
        CommandBus $commandBus
    ): JsonResponse
    {
        set_time_limit(180);
        $input = new Input();

        if ($this->isGranted("ROLE_ADMIN") || $this->isGranted("ROLE_RCC")) {
            // Если администратор или руководитель КЦ

            $input->setParameters($request->query->all());
        } else if ($this->isGranted("ROLE_TEAM_LEADER"))  {
            // Если только руководитель группы

            if (!$this->getUser()->getGroup() instanceof Entity\UserGroup) {
                throw new Http\ForbiddenException("To access the list, you need to join the group.");
            }

            $input->setParameters($request->query->all());

            // Переопределяю user_group_id = <id группы текущего пользователя>
            $input->setParameter("user_group_id", $this->getUser()->getGroup()->getId());
        } else {
            // Если только оператор

            if (!$this->getUser()->getProject() instanceof Entity\Project) {
                throw new Http\ForbiddenException("Требуется установить проект.");
            }

            $input->setParameters($request->query->all());

            // Переопределяю owner_id = <id текущего пользователя>
            $input->setParameter("owner_id",  $this->getUser()->getId());
        }

        return $this->json($commandBus
            ->get("StatisticAllCalls")
            ->setup($input)
            ->validate()
            ->handle()
            ->getData());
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
        Request    $request,
        CommandBus $commandBus
    ): JsonResponse
    {
        $input = new Input();

        if ($this->isGranted("ROLE_ADMIN") || $this->isGranted("ROLE_RCC")) {
            // Если администратор или руководитель КЦ

            $input->setParameters($request->query->all());
        } else if ($this->isGranted("ROLE_TEAM_LEADER"))  {
            // Если только руководитель группы

            if (!$this->getUser()->getGroup() instanceof Entity\UserGroup) {
                throw new Http\ForbiddenException("To access the list, you need to join the group.");
            }

            $input->setParameters($request->query->all());

            // Переопределяю user_group_id = <id группы текущего пользователя>
            $input->setParameter("user_group_id", $this->getUser()->getGroup()->getId());
        } else {
            // Если только оператор

            if (!$this->getUser()->getProject() instanceof Entity\Project) {
                throw new Http\ForbiddenException("Требуется установить проект.");
            }

            $input->setParameters($request->query->all());

            // Переопределяю owner_id = <id текущего пользователя>
            $input->setParameter("owner_id",  $this->getUser()->getId());
        }

        $data = $commandBus
            ->get("StatisticActivity")
            ->setup($input)
            ->validate()
            ->handle()
            ->getData();

        return $this->json($data);

//        // $propertyValidator->validate($request->query->all(), $this->constraints());
//
//        // Преобразование TIMESTAMP в DateTime
//        $dateStart = new DateTime();
//        $dateEnd = new DateTime();
//        switch ($dateString = $request->get("date", "today")) {
//            case "today":
//            {
//                // Сегодня
//                $dateStart->setTime(0, 0);
//                $dateEnd->setTime(23, 59, 59);
//                break;
//            }
//            case "yesterday":
//            {
//                // Вчера
//                $dateStart->sub(new DateInterval("P1D"));
//                $dateStart->setTime(0, 0);
//                $dateEnd->sub(new DateInterval("P1D"));
//                $dateEnd->setTime(23, 59, 59);
//                break;
//            }
//            case "this_week":
//            {
//                // Эта неделя
//                $dateStart->sub(new DateInterval("P1W"));
//                $dateStart->setTime(0, 0);
//                $dateEnd->setTime(23, 59, 59);
//                break;
//            }
//            case "last_week":
//            {
//                // На прошлой неделе
//                $dateStart->sub(new DateInterval("P2W"));
//                $dateStart->setTime(0, 0);
//                $dateEnd->sub(new DateInterval("P1W"));
//                $dateEnd->setTime(23, 59, 59);
//                break;
//            }
//            case "month":
//            {
//                // Месяц
//                $dateStart->sub(new DateInterval("P1M"));
//                $dateStart->setTime(0, 0);
//                $dateEnd->setTime(23, 59, 59);
//                break;
//            }
//            default:
//            {
//                [$timestampStart, $timestampEnd] = explode(",", $dateString, 2);
//                $dateStart->setTimestamp($timestampStart);
//                $dateEnd->setTimestamp($timestampEnd);
//                $dateEnd->setTime(23, 59, 59);
//            }
//        }
//
//        if (is_array($request->get("target_users", []))) {
//            $target_users = $request->get("target_users", []);
//        } else {
//            $target_users[] = $request->get("target_users");
//        }
//
//        if (is_array($request->get("target_groups", []))) {
//            $target_groups = $request->get("target_groups", []);
//        } else {
//            $target_groups[] = $request->get("target_groups");
//        }
//
//        if (is_array($request->get("target_actions", StatsActivityType::toArray()))) {
//            $target_actions = $request->get("target_actions", StatsActivityType::toArray());
//        } else {
//            $target_actions[] = $request->get("target_actions");
//        }
//
//        if ($request->get("project_id") != null) {
//            $project_id = $request->get("project_id");
//        } else {
//            $project_id = 0;
//        }
//
//        // Опциональный параметр для вывода времени простоя оператора
//        $notWorkTimeOptional = $request->query->getBoolean("not_work_time");
//
//        $contactHistoryResult = $statsActivityRepository->fetch(
//            new DatePeriod($dateStart, new DateInterval('P1D'), $dateEnd),
//            $target_users,
//            $target_groups,
//            $target_actions,
//            $project_id
//        );
//
//        // Приведение типа
//        $collection = new ArrayCollection(array_map(function ($item) {
//            // Преобразование строкового значение в тип integer
//            $item["seconds"] = (integer)$item["seconds"];
//            return $item;
//        }, $contactHistoryResult));
//
//        // Итератор
//        $collectionIterator = $collection->getIterator();
//
//        // Группировка массива
//        $newCollection = []; // Новая коллекция
//        while (true) {
//            $current = $collectionIterator->current();
//
//            if (is_null($current)) {
//                break;
//            }
//
//            $found = false;
//            // Попытка найти пользователя в новой коллекции
//            foreach ($newCollection as $key => $item) {
//                if ($item["user_id"] === $current["user_id"]) {
//                    $newCollection[$key]["activity"][] = [
//                        "title" => $translator->trans($current["name"]),
//                        "name" => $current["name"],
//                        "seconds" => $current["seconds"],
//                        "count_call" => $current["count_call"]
//                    ];
//                    $found = true; // Пользователь найден и сгруппирован
//                }
//            }
//
//            // Если на предыдущем не нашли, добавляем текущий элемент
//            if (!$found) {
//                $name = $current["name"];
//                $seconds = $current["seconds"];
//                $countCall = $current["count_call"];
//
//                // Удалить ненужные ключи
//                unset($current["name"]);
//                unset($current["seconds"]);
//                unset($current["count_call"]);
//
//                $newCollection[] = array_merge(["activity" => [
//                    [
//                        "title" => $translator->trans($name),
//                        "name" => $name,
//                        "seconds" => $seconds,
//                        "count_call" => $countCall
//                    ]
//                ]], $current);
//            }
//
//            $collectionIterator->next();
//        }
//
//        // Заполнение пустых значений
//        foreach ($newCollection as $keyOuter => $itemOuter) {
//
//            // Здесь в цикле я перебираю все типы действий в массиве $newCollection
//            foreach (StatsActivityType::toArray() as $name) {
//                $found = false;
//                foreach ($newCollection[$keyOuter]["activity"] as $keyInner => $itemInner) {
//                    if ($newCollection[$keyOuter]["activity"][$keyInner]["name"] == $name) {
//                        $found = true;
//                    }
//                }
//
//                if (!$found) {
//                    // Если найти не удалось, заполняю нулевым значением для симметрии
//                    // Но только в случае если это действительно требуется
//                    if (in_array($name, $target_actions))
//                        $newCollection[$keyOuter]["activity"][] = [
//                            "name" => $name, // Тип действия
//                            "seconds" => 0 // Что-бы график не ломался
//                        ];
//                }
//            }
//        }
//
//        $StatsActivityType = StatsActivityType::toArray();
//
//        // Заполняем вычисляемое значение "Несанкционированные перерывы"
//        if ($notWorkTimeOptional) {
//            $sumCountCall = 0;
//            $allSeconds = 0;
//            foreach ($newCollection as $keyOuter => $itemOuter) {
//                foreach ($newCollection[$keyOuter]["activity"] as $keyInner => $itemInner) {
//                    if (array_key_exists("count_call", $itemInner)) {
//                        // Сумма всех звонков
//                        $sumCountCall += (integer)$itemInner["count_call"];
//                        // Сумма всех секунд по типам
//                        $allSeconds += (integer)$itemInner["seconds"];
//                    }
//                }
//
//                $newCollection[$keyOuter]["activity"][] = [
//                    "title" => $translator->trans(StatsActivityType::UNAUTHORIZED_INTERRUPTIONS),
//                    "name" => StatsActivityType::UNAUTHORIZED_INTERRUPTIONS, // Тип действия
//                    "seconds" => (integer)round($allSeconds / $sumCountCall)
//                ];
//
//                // Обнуляем счетчик
//                $allSeconds = 0;
//                $sumCountCall = 0;
//
////								// Убираем ключ count_call из других типов действий
////								foreach ($newCollection[$keyOuter]["activity"] as $k => $val) {
////										unset($newCollection[$keyOuter]["activity"][$k]["count_call"]);
////								}
//            }
//            // Добавляем описание в meta
//            array_push($StatsActivityType, "unauthorized_interruptions");
//
//        } else {
//            foreach ($newCollection as $keyOuter => $itemOuter) {
//                foreach ($newCollection[$keyOuter]["activity"] as $k => $val) {
//                    unset($newCollection[$keyOuter]["activity"][$k]["count_call"]);
//                }
//            }
//        }

//        return $this->json([
//            "meta" => [
//                "name" => "array",
//                // Это все доступные типы действий
//                "types" => array_map(function ($e) use ($translator) {
//                    return [
//                        "title" => $translator->trans($e),
//                        "name" => $e
//                    ];
//                }, $StatsActivityType)
//            ],
//            "data" => $newCollection
//        ]);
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

        $contactHistoryResult = $statsActivityRepository->fetch(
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
                        "title" => $translator->trans($current["name"]),
                        "type" => $current["name"],
                        "seconds" => $current["seconds"],
                        "unauthorized_seconds" => $current["unauthorized_seconds"],
                        "count_call" => $current["count_call"]
                    ];
                    $found = true; // Пользователь найден и сгруппирован

                }
            }

            // Если на предыдущем не нашли, добавляем текущий элемент
            if (!$found) {
                $name = $current["name"];
                $seconds = $current["seconds"];
                $unauthorized_seconds = $current["unauthorized_seconds"];
                $countCall = $current["count_call"];

                // Удалить ненужные ключи
                unset($current["name"]);
                unset($current["seconds"]);
                unset($current["unauthorized_seconds"]);
                unset($current["count_call"]);

                $newCollection[] = array_merge(["activity" => [
                    [
                        "title" => $translator->trans($name),
                        "type" => $name,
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
            foreach (StatsActivityType::toArray() as $name) {
                $found = false;
                foreach ($newCollection[$keyOuter]["activity"] as $keyInner => $itemInner) {
                    if ($newCollection[$keyOuter]["activity"][$keyInner]["name"] == $name) {
                        $found = true;
                    }
                }

                if (!$found) {
                    // Если найти не удалось, заполняю нулевым значением для симметрии
                    // Но только в случае если это действительно требуется
                    if (in_array($name, $target_actions))
                        $newCollection[$keyOuter]["activity"][] = [
                            "type" => $name, // Тип действия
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
     * Количество прозвоненых клиентов
     *
     * @Route(
     *     path="/clients-calls",
     *     methods={"GET"}
     *   )
     * @param Request                              $request
     * @param \Src\Component\CommandBus\CommandBus $commandBus
     *
     * @return JsonResponse
     * @throws \Src\Exception\Http\BadRequestException
     */
    public function clientCalls(
        Request $request,
        CommandBus $commandBus
    ): JsonResponse
    {
       $count = $commandBus
           ->get("StatisticClientCalls")
           ->handle(new Input($request->query->all()));

        return $this->json([
            "count" => $count
        ]);
    }
}
