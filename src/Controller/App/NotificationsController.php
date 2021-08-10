<?php

namespace Src\Controller\App;

use Src\Classes\AbstractController;
use Src\Component\CommandBus\CommandBus;
use Src\Component\CommandBus\Input\Input;
use Src\Exception\Http\BadRequestException;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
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
     * @throws BadRequestException
     */
    public function getNotifications(CommandBus $commandBus, Request $request): JsonResponse
    {
        return $commandBus->get("NotificationGet")->handle(new Input($request->query->all()));
    }

    /**
     * @Route(
     *     path="/{id}",
     *     methods={"DELETE"}
     * )
     * @param int        $id
     * @param CommandBus $commandBus
     *
     * @return JsonResponse
     * @throws BadRequestException
     */
    public function deleteNotifications(int $id, CommandBus $commandBus)
    {
        return $commandBus->get("NotificationClose")->handle(new Input(["id" => $id]));
    }
}
