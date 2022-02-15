<?php

namespace App\Controller\App;

use App\Classes\AbstractController;
use App\Component\CommandBus\CommandBus;
use App\Component\CommandBus\Input\Input;
use App\Repository\ChatMessengerIntegrationRepository;
use App\Repository\ChatMessengerRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Serializer\Normalizer\AbstractNormalizer;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;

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
        return $this->json($chatMessengerRepository->findAll());
    }

    /**
     * Получаем доступные параметры для интеграции
     *
     * @Route(
     *     path="/integrations/{id}",
     *     requirements={"id": "\w+"},
     *     methods={"GET"}
     * )
     *
     * @param string                             $id
     * @param ChatMessengerIntegrationRepository $chatMessengerIntegrationRepository
     *
     * @return Response
     */
    public function getIntegration(
        int $id,
        ChatMessengerIntegrationRepository $chatMessengerIntegrationRepository
    ): Response
    {

        $params = $chatMessengerIntegrationRepository->find($id);

        return $this->json($params);
    }

    /**
     * Добавляем параметры сессию.
     *
     * @Route(
     *     path="/integrations/{id}",
     *     methods={"POST"}
     * )
     * @param int        $id
     * @param Request    $request
     * @param CommandBus $commandBus
     *
     * @return Response
     */
    public function createIntegration(
        int        $id,
        Request    $request,
        CommandBus $commandBus
    ): Response
    {
        $input = new Input($request->request->all());
        $input->setParameter("messengers_id", $id);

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
     *     path="/integrations/{id}",
     *     methods={"PATCH"}
     * )
     * @param int        $id
     * @param Request    $request
     * @param CommandBus $commandBus
     *
     * @return Response
     */
    public function updateIntegration(
        int        $id,
        Request    $request,
        CommandBus $commandBus
    ): Response
    {
        $input = new Input($request->request->all());
        $input->setParameter("id", $id);

        $commandBus
            ->get("ChatIntegrationEdit")
            ->setup($input)
            ->validate()
            ->handle()
            ->getData();

        return new Response("");
    }

    /**
     * Создаём сессию.
     *
     * @Route(
     *     path="/integrations/{id}/session_start",
     *     methods={"POST"}
     * )
     * @param int        $id
     * @param Request    $request
     * @param CommandBus $commandBus
     *
     * @return Response
     */
    public function setSession(
        int        $id,
        Request    $request,
        CommandBus $commandBus
    ): Response
    {
        $input = new Input($request->request->all());
        $input->setParameter("id", $id);

        return $this->json($commandBus
            ->get("ChatIntegrationSessionCreate")
            ->setup($input)
            ->validate()
            ->handle()
            ->getData());
    }

    /**
     * Проходим верификацию сессии.
     *
     * @Route(
     *     path="/integrations/{id}/session_verify",
     *     methods={"POST"}
     * )
     * @param int        $id
     * @param Request    $request
     * @param CommandBus $commandBus
     *
     * @return Response
     */
    public function verifySession(
        int        $id,
        Request    $request,
        CommandBus $commandBus
    ): Response
    {
        $input = new Input($request->request->all());
        $input->setParameter("id", $id);

        return $this->json($commandBus
            ->get("ChatIntegrationSessionVerify")
            ->setup($input)
            ->validate()
            ->handle()
            ->getData());
    }

    /**
     * Останавливаем сессию
     *
     * @Route(
     *     path="/integrations/{id}/session_stop",
     *     methods={"DELETE"}
     * )
     * @param int        $id
     * @param Request    $request
     * @param CommandBus $commandBus
     *
     * @return Response
     */
    public function stopSession(
        int        $id,
        Request    $request,
        CommandBus $commandBus
    ): Response
    {
        $input = new Input($request->query->all());
        $input->setParameter("id", $id);

        return $this->json($commandBus
            ->get("ChatIntegrationSessionStop")
            ->setup($input)
            ->validate()
            ->handle()
            ->getData());
    }

    /**
     * Останавливаем сессию
     *
     * @Route(
     *     path="/integrations/{id}/session_delete",
     *     methods={"POST"}
     * )
     * @param int        $id
     * @param Request    $request
     * @param CommandBus $commandBus
     *
     * @return Response
     */
    public function deleteSession(
        int        $id,
        Request    $request,
        CommandBus $commandBus
    ): Response
    {
        $input = new Input($request->query->all());
        $input->setParameter("id", $id);

        return $this->json($commandBus
            ->get("ChatIntegrationSessionDelete")
            ->setup($input)
            ->validate()
            ->handle()
            ->getData());
    }
}
