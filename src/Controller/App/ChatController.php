<?php

namespace App\Controller\App;

use App\Classes\AbstractController;
use App\Component\CommandBus\CommandBus;
use App\Component\CommandBus\Input\Input;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

/**
 * Class ContactController
 *
 * @package App\Controller\App
 */
class ChatController extends AbstractController
{

    /**
     * Создаёт новое сообщение.
     *
     * @Route(
     *     path="/chat/messages",
     *     methods={"POST"}
     * )
     * @param Request    $request
     * @param CommandBus $commandBus
     *
     * @return Response
     */
    public function sendMessage(
        Request    $request,
        CommandBus $commandBus
    ): Response
    {
        $input = new Input($request->request->all());

        return $this->json($commandBus
            ->get("ChatMessageCreate")
            ->setup($input)
            ->validate()
            ->handle()
            ->getData());
    }

    /**
     * Создаёт новое сообщение.
     *
     * @Route(
     *     path="/chat/messages",
     *     methods={"GET"}
     * )
     * @param Request    $request
     * @param CommandBus $commandBus
     *
     * @return Response
     */
    public function getMessages(
        Request    $request,
        CommandBus $commandBus
    ): Response
    {
        $input = new Input($request->query->all());

        return $this->json($commandBus
            ->get("ChatGetMessages")
            ->setup($input)
            ->validate()
            ->handle()
            ->getData());
    }
}
