<?php

namespace App\Controller\App;

use App\Service as Service;
use App\Classes\AbstractController;
use App\Component\CommandBus\CommandBus;
use App\Component\CommandBus\Input\Input;
use App\Exception\Http as Http;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

/**
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class WebHookController extends AbstractController
{

    /**
     *
     * @Route(
     *     path="/webhook/{hook}",
     *     methods={"POST"}
     * )
     * @param string                               $hook
     * @param Request                              $request
     * @param \App\Component\CommandBus\CommandBus $commandBus
     *
     * @return Response
     * @throws \App\Exception\Http\NotFoundException
     */
    public function webhookHandler(
        string     $hook,
        Request    $request,
        CommandBus $commandBus
    ): Response
    {
        $commandsAvailable = [
            "ms.telegram" => "WebHookTelegram",
            "ms.whatsapp" => "WebHookWhatsApp",
            "ms.ws.user-status" => "WebHooksUserStatus"
        ];

        if (!key_exists($hook, $commandsAvailable)) {
            throw new Http\NotFoundException("Webhook is not available.");
        }

        return $this->json($commandBus
            ->get($commandsAvailable[$hook])
            ->setup(new Input($request->toArray()))
            ->handle()
            ->getData());
    }
}
