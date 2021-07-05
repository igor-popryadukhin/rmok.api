<?php

namespace Src\Controller\App;

use Doctrine\ORM\EntityManagerInterface;
use Src\Classes\AbstractController;
use Src\DBAL\LogActionType;
use Src\Entity\User;
use Src\Exception\Http\NotFoundException;
use Src\Repository\UserRepository;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;


/**
 *
 */
class UserScheduleController extends AbstractController
{
    /**
     * @Route(
     *     path="/users/{id}/schedule",
     *     requirements={"id": "\d+"},
     *     methods={"GET"}
     *   )
     * @param int            $id
     * @param UserRepository $userRepository
     *
     * @return JsonResponse
     * @throws NotFoundException
     */
    public function getSchedule(
        int $id,
        UserRepository $userRepository
    ): Response
    {
        $user = $userRepository->find($id);

        if (!$user instanceof User) {
            throw new NotFoundException("User not found.", "user_not_found");
        }

        $this->logInfo(LogActionType::USERSCHEDULE_GETSCHEDULE);

        return $this->json($user->getSchedule() ?? []);
    }

    /**
     * @Route(
     *     path="/users/{id}/schedule",
     *     requirements={"id": "\d+"},
     *     methods={"PATCH"}
     *   )
     * @param int                    $id
     * @param Request                $request
     * @param UserRepository         $userRepository
     * @param EntityManagerInterface $entityManager
     *
     * @return Response
     * @throws NotFoundException
     */
    public function setSchedule(
        int $id,
        Request $request,
        UserRepository $userRepository,
        EntityManagerInterface $entityManager
    ): Response
    {
        $user = $userRepository->find($id);

        if (!$user instanceof User) {
            throw new NotFoundException("User not found.", "user_not_found");
        }

        $user->setSchedule(json_decode($request->getContent()));
        $entityManager->flush();

        $this->logInfo(LogActionType::USERSCHEDULE_SETSCHEDULE);

        return new Response("");
    }
}
