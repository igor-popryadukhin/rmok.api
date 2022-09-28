<?php

namespace App\Controller;

use App\Classes\AbstractController;
use App\Component\CommandBus\CommandBus;
use App\Component\CommandBus\Input\Input;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

/**
 * Class ContactController.
 */
class ChatController extends AbstractController
{
    /**
     * Создаёт новое сообщение.
     */
    #[Route(path: '/chat/messages', methods: ['POST'])]
    public function sendMessage(
        Request $request,
        CommandBus $commandBus
    ): Response {
        $input = new Input($request->request->all());

        return $this->json($commandBus
            ->get('ChatMessageCreate')
            ->setup($input)
            ->validate()
            ->handle()
            ->getData());
    }

    /**
     * Создаёт новое сообщение.
     */
    #[Route(path: '/chat/messages', methods: ['GET'])]
    public function getMessages(
        Request $request,
        CommandBus $commandBus
    ): Response {
        $input = new Input($request->query->all());

        return $this->json($commandBus
            ->get('ChatGetMessages')
            ->setup($input)
            ->validate()
            ->handle()
            ->getData());
    }
}
