<?php

namespace App\Controller\App;

use App\Classes\AbstractController;
use App\Component\CommandBus\CommandBus;
use App\Component\CommandBus\Input\Input;
use App\Repository\ChatMessengerRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

/**
 * Class ChatIntegrationController
 *
 * @package App\Controller\App
 */
class ChatIntegrationController extends AbstractController
{

    /**
     * Получаем доступные мессенджеры для интеграции
     *
     * @Route(
     *     path="/integrations/messengers",
     *     methods={"GET"}
     * )
     *
     * @param ChatMessengerRepository $chatMessengerRepository
     *
     * @return Response
     */
    public function getMessengers(
        ChatMessengerRepository $chatMessengerRepository
    ): Response
    {
        // TODO Пропустить через нормализатор
        return $this->json($chatMessengerRepository->findAll());
    }

    /**
     * Добавляем параметры сессию.
     *
     * @Route(
     *     path="/integrations",
     *     methods={"POST"}
     * )
     * @param Request    $request
     * @param CommandBus $commandBus
     *
     * @return Response
     */
    public function setIntegration(
        Request    $request,
        CommandBus $commandBus
    ): Response
    {
        $input = new Input($request->request->all());

        return $this->json($commandBus
            ->get("ChatIntegrationCreate")
            ->setup($input)
            ->validate()
            ->handle()
            ->getData());
    }

    /**
     * Редактируем параметры сессию.
     *
     * @Route(
     *     path="/integrations",
     *     methods={"PATCH"}
     * )
     * @param Request    $request
     * @param CommandBus $commandBus
     *
     * @return Response
     */
    public function updateIntegration(
        Request    $request,
        CommandBus $commandBus
    ): Response
    {
        $input = new Input($request->request->all());

        return $this->json($commandBus
            ->get("ChatIntegrationEdit")
            ->setup($input)
            ->validate()
            ->handle()
            ->getData());
    }

    /**
     * Создаём сессию.
     *
     * @Route(
     *     path="/integrations/session",
     *     methods={"POST"}
     * )
     * @param Request    $request
     * @param CommandBus $commandBus
     *
     * @return Response
     */
    public function setSession(
        Request    $request,
        CommandBus $commandBus
    ): Response
    {
        $input = new Input($request->request->all());

        return $this->json($commandBus
            ->get("ChatIntegrationSessionCreate")
            ->setup($input)
            ->validate()
            ->handle()
            ->getData());
    }

    /**
     * Удаляем сессию
     *
     * @Route(
     *     path="/integrations/session",
     *     methods={"DELETE"}
     * )
     * @param Request    $request
     * @param CommandBus $commandBus
     *
     * @return Response
     */
    public function deleteSession(
        Request    $request,
        CommandBus $commandBus
    ): Response
    {
        $input = new Input($request->query->all());

        return $this->json($commandBus
            ->get("ChatIntegrationSessionDelete")
            ->setup($input)
            ->validate()
            ->handle()
            ->getData());
    }
}
