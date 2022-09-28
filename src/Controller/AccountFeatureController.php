<?php

namespace App\Controller;

use App\Classes\AbstractController;
use App\Entity\User;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Serializer\Exception\ExceptionInterface;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;

/**
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
#[Route(path: '/account/features')]
class AccountFeatureController extends AbstractController
{
    /**
     * @throws ExceptionInterface
     */
    #[Route(path: '/profile', methods: ['GET'])]
    public function getProfile(NormalizerInterface $normalizer): JsonResponse
    {
        /** @var User $user */
        $user = $this->getUser();

        $userNormalized = $normalizer->normalize($user, 'json', [
            'project',
            'organization',
            'role',
            'role.permissions',
            'country',
            'pbx_configuration.credentials',
            'pbx_configuration.rtc_configuration',
        ]);

        return $this->json($userNormalized);
    }
}
