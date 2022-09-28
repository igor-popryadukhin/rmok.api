<?php

namespace App\Controller;

use App\Classes\AbstractController;
use App\DBAL\LogActionType;
use App\Entity\User;
use App\Exception\Http\NotFoundException;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class UserScheduleController extends AbstractController
{
    /**
     * @return JsonResponse
     *
     * @throws NotFoundException
     */
    #[Route(path: '/users/{id}/schedule', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function getSchedule(
        int $id,
        UserRepository $userRepository
    ): Response {
        $user = $userRepository->find($id);

        if (!$user instanceof User) {
            throw new NotFoundException('User not found.', 'user_not_found');
        }

        return $this->json($user->getSchedule() ?? []);
    }

    /**
     * @throws NotFoundException
     */
    #[Route(path: '/users/{id}/schedule', requirements: ['id' => '\d+'], methods: ['PATCH'])]
    public function setSchedule(
        int $id,
        Request $request,
        UserRepository $userRepository,
        EntityManagerInterface $entityManager
    ): Response {
        $user = $userRepository->find($id);

        if (!$user instanceof User) {
            throw new NotFoundException('User not found.', 'user_not_found');
        }

        $user->setSchedule(json_decode($request->getContent()));
        $entityManager->flush();

        $this->logInfo(LogActionType::USERSCHEDULE_SETSCHEDULE);

        return new Response('');
    }
}
