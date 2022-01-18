<?php

namespace App\Controller\App;

use App\Classes\AbstractController;
use App\Component\CommandBus\CommandBus;
use App\Component\CommandBus\Input\Input;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

/**
 * @Route("/auto-dialers")
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class AutodialerController extends AbstractController
{
    /**
     * @Route(
     *     methods={"GET"}
     * )
     * @param \App\Component\CommandBus\CommandBus      $commandBus
     * @param \Symfony\Component\HttpFoundation\Request $request
     *
     * @return \Symfony\Component\HttpFoundation\Response
     */
    public function getAutodialer(CommandBus $commandBus, Request $request): Response
    {
        return $this->json($commandBus
            ->get("AutodialerGetList")
            ->setup(new Input($request->query->all()))
            ->validate()
            ->handle()
            ->getData());
    }

    /**
     * @Route(
     *     path="/{id}",
     *     methods={"GET"}
     * )
     * @param int                                  $id
     * @param \App\Component\CommandBus\CommandBus $commandBus
     *
     * @return \Symfony\Component\HttpFoundation\Response
     */
    public function getAutodialerById(
        int        $id,
        CommandBus $commandBus
    ): Response
    {
        return $this->json($commandBus
            ->get("AutodialerGetById")
            ->setup(new Input([
                "id" => $id
            ]))
            ->validate()
            ->handle()
            ->getData());
    }

    /**
     * @Route(
     *     path="/{id}/summary",
     *     methods={"GET"}
     * )
     * @param int                                  $id
     * @param \App\Component\CommandBus\CommandBus $commandBus
     *
     * @return \Symfony\Component\HttpFoundation\Response
     */
    public function getAutodialerSummary(
        int        $id,
        CommandBus $commandBus
    ): Response
    {
        return $this->json($commandBus
            ->get("AutodialerGetSummary")
            ->setup(new Input([
                "id" => $id
            ]))
            ->validate()
            ->handle()
            ->getData());
    }

    /**
     * @Route(
     *     path="/{id}/calls",
     *     methods={"GET"}
     * )
     * @param int                                       $id
     * @param \Symfony\Component\HttpFoundation\Request $request
     * @param \App\Component\CommandBus\CommandBus      $commandBus
     *
     * @return \Symfony\Component\HttpFoundation\Response
     */
    public function getCalls(
        int        $id,
        Request    $request,
        CommandBus $commandBus
    ): Response
    {
        $input = new Input($request->query->all());
        $input->setParameter("id", $id);

        return $this->json($commandBus
            ->get("AutodialerGetCalls")
            ->setup($input)
            ->validate()
            ->handle()
            ->getData());
    }

    /**
     * @Route(
     *     path="/{id}/calls/{call_id}",
     *     methods={"GET"}
     * )
     * @param int                                       $id
     * @param int                                       $call_id
     * @param \Symfony\Component\HttpFoundation\Request $request
     * @param \App\Component\CommandBus\CommandBus      $commandBus
     *
     * @return \Symfony\Component\HttpFoundation\Response
     */
    public function getCallById(
        int        $id,
        int        $call_id,
        Request    $request,
        CommandBus $commandBus
    ): Response
    {
        return $this->json($commandBus
            ->get("AutodialerGetCallById")
            ->setup(new Input([
                "id" => $call_id
            ]))
            ->validate()
            ->handle()
            ->getData());
    }


    /**
     * @Route(
     *     path="/{id}/journal",
     *     methods={"GET"}
     * )
     * @param int                                       $id
     * @param \Symfony\Component\HttpFoundation\Request $request
     * @param \App\Component\CommandBus\CommandBus      $commandBus
     *
     * @return \Symfony\Component\HttpFoundation\Response
     */
    public function getJournal(
        int        $id,
        Request    $request,
        CommandBus $commandBus
    ): Response
    {
        $input = new Input();
        $input->setParameters($request->query->all());
        $input->setParameter("id", $id);

        return $this->json($commandBus
            ->get("AutodialerGetJournal")
            ->setup($input)
            ->validate()
            ->handle()
            ->getData());
    }

    /**
     * @Route(
     *     path="/{id}/stats/online",
     *     methods={"GET"}
     * )
     * @param int                                       $id
     * @param \Symfony\Component\HttpFoundation\Request $request
     * @param \App\Component\CommandBus\CommandBus      $commandBus
     *
     * @return \Symfony\Component\HttpFoundation\Response
     */
    public function getStatsOnline(
        int        $id,
        Request    $request,
        CommandBus $commandBus
    ): Response
    {
        return $this->json($commandBus
            ->get("AutodialerGetStatisticOnline")
            ->setup(new Input([
                "id" => $id,
                ...$request->query->all()
            ]))
            ->validate()
            ->handle()
            ->getData());
    }

    /**
     * @Route(
     *     path="/{id}/{state}",
     *     requirements={
     *     "id": "\d+",
     *     "state": "start|stop"
     *     },
     *     methods={"GET"}
     * )
     * @param int                                  $id
     * @param string                               $state
     * @param \App\Component\CommandBus\CommandBus $commandBus
     *
     * @return \Symfony\Component\HttpFoundation\Response
     */
    public function startOrStop(
        int        $id,
        string     $state,
        CommandBus $commandBus
    ): Response
    {
        $input = new Input([
            "id" => $id
        ]);

        switch ($state) {
            case "start": {
                $commandBus
                    ->get("AutodialerStart")
                    ->setup($input)
                    ->validate()
                    ->handle();
                break;
            }
            case "stop": {
                $commandBus
                    ->get("AutodialerStop")
                    ->setup($input)
                    ->validate()
                    ->handle();
                break;
            }
        }
        return new Response();
    }

    /**
     * Создаёт параметры "автообзвона".
     *
     * @Route(
     *     methods={"POST"}
     * )
     * @param \Symfony\Component\HttpFoundation\Request $request
     * @param \App\Component\CommandBus\CommandBus      $commandBus
     *
     * @return \Symfony\Component\HttpFoundation\Response
     */
    public function autodialerCreate(
        Request    $request,
        CommandBus $commandBus
    ): Response
    {
        return $this->json($commandBus
            ->get("AutodialerCreate")
            ->setup(new Input($request->request->all()))
            ->validate()
            ->handle()
            ->getData(), 201);
    }

    /**
     * Редактирует параметры автодозвона.
     *
     * @Route(
     *     path="/{id}",
     *     methods={"PATCH"}
     * )
     * @param int                                       $id
     * @param \Symfony\Component\HttpFoundation\Request $request
     * @param \App\Component\CommandBus\CommandBus      $commandBus
     *
     * @return \Symfony\Component\HttpFoundation\Response
     */
    public function edit(
        int        $id,
        Request    $request,
        CommandBus $commandBus
    ): Response
    {
        $input = new Input();
        $input->setParameters($request->request->all());
        $input->setParameter("id", $id);

        $commandBus
            ->get("AutodialerEdit")
            ->setup($input)
            ->validate()
            ->handle();

        return new Response("");
    }


    /**
     * Возвращает системные статусы автодозвона.
     *
     * @Route(
     *     path="/system-statuses",
     *     methods={"GET"}
     * )
     * @param \App\Component\CommandBus\CommandBus $commandBus
     *
     * @return \Symfony\Component\HttpFoundation\Response
     */
    public function getSystemStatuses(
        CommandBus $commandBus
    ): Response
    {
        return $this->json($commandBus
            ->get("AutodialerGetSystemStatuses")
            ->validate()
            ->handle()->getData());
    }

    /**
     *
     *
     * @Route(
     *     path="/{autodialer_id}/add-contacts",
     *     methods={"POST"}
     * )
     * @param int                                       $autodialer_id
     * @param \Symfony\Component\HttpFoundation\Request $request
     * @param \App\Component\CommandBus\CommandBus      $commandBus
     *
     * @return \Symfony\Component\HttpFoundation\Response
     */
    public function addContacts(
        int        $autodialer_id,
        Request    $request,
        CommandBus $commandBus
    ): Response
    {
        $input = new Input();
        $input->setParameters($request->request->all());
        $input->setParameter("autodialer_id", $autodialer_id);

        $commandBus
            ->get("AutodialerAddContacts")
            ->setup($input)
            ->validate()
            ->handle();

        return new Response("", Response::HTTP_ACCEPTED);
    }

    /**
     *
     *
     * @Route(
     *     path="/{autodialer_id}/contacts",
     *     methods={"DELETE"}
     * )
     * @param int                                       $autodialer_id
     * @param \Symfony\Component\HttpFoundation\Request $request
     * @param \App\Component\CommandBus\CommandBus      $commandBus
     *
     * @return \Symfony\Component\HttpFoundation\Response
     */
    public function deleteContacts(
        int        $autodialer_id,
        Request    $request,
        CommandBus $commandBus
    ): Response
    {
        $input = new Input();
        $input->setParameters($request->query->all());
        $input->setParameter("autodialer_id", $autodialer_id);

        $commandBus
            ->get("AutodialerDeleteContacts")
            ->setup($input)
            ->validate()
            ->handle();

        return new Response("", Response::HTTP_OK);
    }

    /**
     *
     *
     * @Route(
     *     path="/{id}/operators",
     *     methods={"GET"}
     * )
     * @param int                                       $id
     * @param \Symfony\Component\HttpFoundation\Request $request
     * @param \App\Component\CommandBus\CommandBus      $commandBus
     *
     * @return \Symfony\Component\HttpFoundation\Response
     */
    public function getOperators(
        int        $id,
        Request    $request,
        CommandBus $commandBus
    ): Response
    {
        $input = new Input();
        $input->setParameters($request->request->all());
        $input->setParameter("autodialer_id", $id);
        $input->setParameter("offset", $request->get("offset", 0));
        $input->setParameter("count", $request->get("count", 30));

        return $this->json($commandBus
            ->get("AutodialerGetOperators")
            ->setup($input)
            ->validate()
            ->handle()
            ->getData());
    }

    /**
     * Добавляет операторов в список автодозвона.
     *
     * @Route(
     *     path="/{id}/operators",
     *     methods={"POST"}
     * )
     * @param int                                       $id
     * @param \Symfony\Component\HttpFoundation\Request $request
     * @param \App\Component\CommandBus\CommandBus      $commandBus
     *
     * @return \Symfony\Component\HttpFoundation\Response
     */
    public function addOperators(
        int        $id,
        Request    $request,
        CommandBus $commandBus
    ): Response
    {
        $input = new Input();
        $input->setParameters($request->request->all());
        $input->setParameter("autodialer_id", $id);

        $commandBus
            ->get("AutodialerAddOperators")
            ->setup($input)
            ->validate()
            ->handle();

        return new Response("", Response::HTTP_NO_CONTENT);
    }

    /**
     * Исключает (не удаляет) оператора из списка автодозвона.
     *
     * @Route(
     *     path="/{id}/operators/exclude",
     *     methods={"GET", "POST"}
     * )
     * @param int                                       $id
     * @param \Symfony\Component\HttpFoundation\Request $request
     * @param \App\Component\CommandBus\CommandBus      $commandBus
     *
     * @return \Symfony\Component\HttpFoundation\Response
     */
    public function excludeOperators(
        int        $id,
        Request    $request,
        CommandBus $commandBus
    ): Response
    {
        $input = new Input();
        $input->setParameters(array_merge($request->request->all(), $request->query->all()));
        $input->setParameter("autodialer_id", $id);

        $commandBus
            ->get("AutodialerExcludeOperators")
            ->setup($input)
            ->validate()
            ->handle();

        return new Response("", Response::HTTP_NO_CONTENT);
    }
}
