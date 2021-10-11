<?php

namespace Src\Controller\App;

use Src\Classes\AbstractController;
use Src\Message\ContactComputeQueue;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Routing\Annotation\Route;

/**
 * Class ContactQueueController
 *
 * @package Src\Controller\App
 * @Route("/contacts/queue")
 */
class ContactQueueController extends AbstractController
{
    /**
     * @Route(
     *     path="/compute",
     *     methods={"GET"}
     * )
     * @param \Symfony\Component\Messenger\MessageBusInterface $messageBus
     *
     * @return \Symfony\Component\HttpFoundation\Response
     */
    public function computeQueue(
        MessageBusInterface $messageBus
    ): Response
    {
        $messageBus->dispatch(new ContactComputeQueue($this->getUser()->getId()));

        return new Response("", 202);
    }


}
