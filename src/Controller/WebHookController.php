<?php

namespace App\Controller;

use App\Classes\AbstractController;
use App\Component\CommandBus\CommandBus;
use App\Component\CommandBus\Input\Input;
use App\Exception\Http\NotFoundException;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

/**
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class WebHookController extends AbstractController
{
    #[Route(
        path: '/webhook/{hook}',
        methods: ['POST']
    )]
    public function webhookHandler(
        string $hook,
        Request $request,
        CommandBus $commandBus
    ): Response {
        $commandsAvailable = [
            'ms.telegram' => 'WebHookTelegram',
            'ms.whatsapp' => 'WebHookWhatsApp',
            'ms.monitoring.user-status' => 'WebHooksUserStatus',
        ];

        if (!key_exists($hook, $commandsAvailable)) {
            throw new NotFoundException('Webhook is not available.');
        }

        return $this->json($commandBus
            ->get($commandsAvailable[$hook])
            ->setup(new Input($request->request->all()))
            ->handle()
            ->getData());
    }
}
