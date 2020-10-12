<?php

namespace App\Controller;

use App\Entity\User;
use App\Repository\UserRepository;
use App\Security\Voter\UserVoter;
use DateTime;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Serializer\Exception\ExceptionInterface;
use Symfony\Component\Serializer\Normalizer\AbstractNormalizer;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;

/**
 * Class UserController
 * @package App\Controller
 * @Route("/users")
 */
class UserController extends AbstractController
{
    /**
     * @Route(methods={"GET"})
     * @param Request $request
     * @param UserRepository $userRepository
     * @param NormalizerInterface $normalizer
     * @return JsonResponse
     * @throws ExceptionInterface
     */
    public function getUsers(Request $request, UserRepository $userRepository, NormalizerInterface $normalizer)
    {
        $this->denyAccessUnlessGranted(UserVoter::CREATE, User::class);
        $users = $userRepository->findUsers(
            $request->get("q", ""),
            $request->get("offset", 0),
            $request->get("count", 100)
        );
        $usersCount = $userRepository->getLastQueryCount();
        $usersNormalized = $normalizer->normalize($users, "json", [
            AbstractNormalizer::ATTRIBUTES => [
                "id",
                "login",
                "firstName",
                "lastName",
                "middleName",
                "userpic",
                "createdAt"
            ],
            AbstractNormalizer::CALLBACKS => [
                "createdAt" => function ($inner) {
                    if ($inner instanceof DateTime) {
                        return $inner->getTimestamp();
                    }
                    return $inner;
                }
            ]
        ]);
        return $this->json([
            "count" => $usersCount,
            "items" => $usersNormalized
        ]);
    }
}
