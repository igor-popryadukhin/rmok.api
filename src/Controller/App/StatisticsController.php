<?php

namespace App\Controller\App;

use App\Classes\AbstractController;
use App\Component\CommandBus\CommandBus;
use App\Component\CommandBus\Input\Input;
use App\Exception\Http as Http;
use App\Security\Open\JWTTokenStorage;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;

/**
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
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
     *     path="/statistics/recent-calls/{type}",
     *     requirements={"type": "[a-z-_0-9]+"},
     *     methods={"GET"}
     *     )
     * @param string                               $type
     * @param Request                              $request
     * @param \App\Component\CommandBus\CommandBus $commandBus
     *
     * @return JsonResponse
     * @throws \App\Exception\Http\NotFoundException
     */
    public function recentCalls(
        string     $type,
        Request    $request,
        CommandBus $commandBus
    ): JsonResponse
    {

        $input = new Input($request->query->all());

        if (!$this->isGranted("ROLE_ADMIN") || !$this->isGranted("ROLE_CCM")) {
            $input->setParameter("owner_id", $this->getUser()->getId());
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
     * Статистика по количеству вызовов на оператора.
     *
     * @Route(
     *     path="/statistics/calls-count",
     *     methods={"GET"}
     *     )
     * @param Request                              $request
     * @param \App\Component\CommandBus\CommandBus $commandBus
     *
     * @return JsonResponse
     */
    public function callsCount(
        Request    $request,
        CommandBus $commandBus
    ): JsonResponse
    {
        if(!$this->isGranted("ROLE_ADMIN") && !$this->isGranted("ROLE_CCM")){
            throw $this->createAccessDeniedException();
        }

        $input = new Input();
        $input->setParameters($request->query->all());

        return $this->json($commandBus
            ->get("StatisticCallsCount")
            ->setup($input)
            ->validate()
            ->handle()
            ->getData());
    }


    /**
     * Статистика по всем вызовам.
     *
     * @Route(
     *     path="/statistics/all-calls",
     *     methods={"GET"}
     *     )
     * @param Request                              $request
     * @param \App\Component\CommandBus\CommandBus $commandBus
     *
     * @return JsonResponse
     */
    public function allCalls(
        Request    $request,
        CommandBus $commandBus
    ): JsonResponse
    {
        $input = new Input();
        $input->setParameters($request->query->all());

        if (!$this->isGranted("ROLE_ADMIN") || !$this->isGranted("ROLE_CCM")) {
            $input->setParameter("owner_id", $this->getUser()->getId());
        }

        //  teacher
        return $this->json($commandBus
            ->get("StatisticAllCalls")
            ->setup($input)
            ->validate()
            ->handle()
            ->getData());
    }


    /**
     * Статистика по всем вызовам.
     *
     * @Route(
     *     path="/statistics/manager-employment",
     *     methods={"GET"}
     *     )
     * @param Request                              $request
     * @param \App\Component\CommandBus\CommandBus $commandBus
     *
     * @return JsonResponse
     */
    public function managerEmployments(
        Request    $request,
        CommandBus $commandBus
    ): JsonResponse
    {
        $input = new Input();
        $input->setParameters($request->query->all());

        if (!$this->isGranted("ROLE_ADMIN") || !$this->isGranted("ROLE_CCM")) {
            $input->setParameter("owner_id", $this->getUser()->getId());
        }

        //  teacher
        return $this->json($commandBus
            ->get("StatisticManagerEmployment")
            ->setup($input)
            ->validate()
            ->handle()
            ->getData());
    }


}
