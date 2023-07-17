<?php

namespace App\Controller;

use App\Entity\UserPBXConfig;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Serializer\Normalizer\AbstractNormalizer;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;

#[Route(path: '/configurations')]
class ConfigurationsController extends AbstractController
{
    #[Route(
        path: '/bpx',
        methods: ['GET']
    )]
    public function getATEConfigurations(
        NormalizerInterface $normalizer
    ): JsonResponse {
        $user = $this->getUser();
        $pbxConfig = $user->getPbxConfig();

        if (!$pbxConfig instanceof UserPBXConfig) {
            $pbxConfig = new UserPBXConfig($user);
            $pbxConfig->setDisplayName('');
            $pbxConfig->setServer('');
            $pbxConfig->setPort(0);
            $pbxConfig->setLogin('');
            $pbxConfig->setPassword('');
        }

        $ateConfigNormalized = $normalizer->normalize($pbxConfig, 'json', [
            AbstractNormalizer::ATTRIBUTES => [
                'displayName',
                'server',
                'port',
                'login',
                'password',
            ],
        ]);

        return $this->json($ateConfigNormalized);
    }

    #[Route(
        path: '/bpx',
        methods: ['PUT']
    )]
    public function putATEConfigurations(Request $request, EntityManagerInterface $manager): Response
    {
        $currentUser = $this->getUser();

        $ateConfig = $currentUser->getPbxConfig();

        $isNew = false;
        if (!$ateConfig instanceof UserPBXConfig) {
            $ateConfig = new UserPBXConfig($currentUser);
            $ateConfig->setUser($currentUser);
            $isNew = true;
        }

        $ateConfig->setLogin($request->get('login'));
        $ateConfig->setPassword($request->get('password'));
        $ateConfig->setServer($request->get('server'));
        $ateConfig->setPort($request->get('port'));
        $ateConfig->setDisplayName($request->get('display_name'));

        if ($isNew) {
            $manager->persist($ateConfig);
        }

        $manager->flush();

        return new Response('', Response::HTTP_NO_CONTENT);
    }
}
