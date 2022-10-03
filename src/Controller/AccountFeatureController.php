<?php

namespace App\Controller;

use JetBrains\PhpStorm\Deprecated;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;

/**
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
#[Route(path: '/account/features')]
class AccountFeatureController extends AbstractController
{

    #[Route(
        path: '/profile',
        methods: ['GET']
    )]
    #[Deprecated(reason: 'Используйте \App\Controller\AccountController::getProfile')]
    public function getProfile(NormalizerInterface $normalizer): JsonResponse
    {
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
