<?php

namespace Src\Controller\App;

use Src\Classes\AbstractController;
use Src\Component\CommandBus\CommandBus;
use Src\Component\CommandBus\Input\Input;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

/**
 * Class NotificationsController
 *
 * @package Src\Controller\App
 * @Route("/notifications")
 */
class NotificationsController extends AbstractController
{
    /**
     * @Route(
     *     methods={"GET"}
     * )
     * @param CommandBus $commandBus
     * @param Request    $request
     *
     * @return JsonResponse
     */
    public function getNotifications(CommandBus $commandBus, Request $request): JsonResponse
    {
        $data = $commandBus
            ->get("NotificationGet")
            ->setup(new Input($request->query->all()))
            ->handle()
            ->getData();

        return $this->json($data);
    }

    /**
     * @Route(
     *     path="/{id}",
     *     methods={"DELETE"}
     * )
     * @param int        $id
     * @param CommandBus $commandBus
     *
     * @return \Symfony\Component\HttpFoundation\Response
     */
    public function deleteNotifications(int $id, CommandBus $commandBus): Response
    {
        $commandBus
            ->get("NotificationClose")
            ->setup(new Input(["id" => $id]))
            ->validate()
            ->handle();

        return new Response();
    }
}
