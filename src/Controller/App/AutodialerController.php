<?php

namespace Src\Controller\App;

use Src\Classes\AbstractController;
use Src\Component\CommandBus\CommandBus;
use Src\Component\CommandBus\Input\Input;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

/**
 * @Route("/autodialer")
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class AutodialerController extends AbstractController
{
    /**
     * @Route(
     *     path="/params",
     *     methods={"GET"}
     * )
     * @param \Src\Component\CommandBus\CommandBus      $commandBus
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
     *     path="/params/{id}",
     *     methods={"GET"}
     * )
     * @param int                                  $id
     * @param \Src\Component\CommandBus\CommandBus $commandBus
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
     *     path="/params/{id}/journal",
     *     methods={"GET"}
     * )
     * @param int                                       $id
     * @param \Symfony\Component\HttpFoundation\Request $request
     * @param \Src\Component\CommandBus\CommandBus      $commandBus
     *
     * @return \Symfony\Component\HttpFoundation\Response
     */
    public function getJournal(
        int        $id,
        Request    $request,
        CommandBus $commandBus
    ): Response
    {
        return $this->json($commandBus
            ->get("AutodialerGetJournal")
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
     *     path="/params/{id}/stats/online",
     *     methods={"GET"}
     * )
     * @param int                                       $id
     * @param \Symfony\Component\HttpFoundation\Request $request
     * @param \Src\Component\CommandBus\CommandBus      $commandBus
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
     *     path="/params/{id}/{state}",
     *     requirements={
     *     "id": "\d+",
     *     "state": "start|stop"
     *     },
     *     methods={"GET"}
     * )
     * @param int                                  $id
     * @param string                               $state
     * @param \Src\Component\CommandBus\CommandBus $commandBus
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
     *     path="/params",
     *     methods={"POST"}
     * )
     * @param \Symfony\Component\HttpFoundation\Request $request
     * @param \Src\Component\CommandBus\CommandBus      $commandBus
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
     * Редактирует параметры автодозвонов.
     *
     * @Route(
     *     path="/params/{id}",
     *     methods={"PATCH"}
     * )
     * @param int                                       $id
     * @param \Symfony\Component\HttpFoundation\Request $request
     * @param \Src\Component\CommandBus\CommandBus      $commandBus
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
//
//    /**
//     * Выполняет команду
//     * @Route(
//     *     path="/params/{id}/exec",
//     *     methods={"POST"}
//     * )
//     * @param int                                       $id
//     * @param \Symfony\Component\HttpFoundation\Request $request
//     * @param \Src\Component\CommandBus\CommandBus      $commandBus
//     *
//     * @return \Symfony\Component\HttpFoundation\Response
//     * @throws \Src\Exception\Http\BadRequestException
//     * @throws \Src\Exception\Http\ForbiddenException
//     */
//    public function exec(
//        int        $id,
//        Request    $request,
//        CommandBus $commandBus
//    ): Response
//    {
//        if ($request->getContentType() != "json") {
//            throw new HttpException\BadRequestException("Invalid content type");
//        }
//
//        if (!$request->request->has("command")) {
//            throw new HttpException\BadRequestException("Отсутствует обязательный параметр [command]");
//        }
//
//        $commandName = $request->request->get("command");
//        $serviceName = "AutodialerExec$commandName";
//
//        if (!$commandBus->has($serviceName)) {
//            throw new HttpException\ForbiddenException("Команда [$commandName] не найдена");
//        }
//
//        $commandBusHandler = $commandBus->get($serviceName);
//
//        $request->request->remove("command");
//
//        $input = new Input([
//            "id" => $id,
//            "params" => $request->request->all()
//        ]);
//
//        $commandBusHandler
//            ->setup($input)
//            ->validate();
//
//        $commandBusHandler->handle();
//        return new Response("", 204);
//    }
}
