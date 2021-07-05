<?php

namespace Src\Controller\App;

use Doctrine\ORM\EntityManagerInterface;
use Src\Classes\AbstractController;
use Src\DBAL\LogActionType;
use Src\Entity\User;
use Src\Entity\UserPBXConfig;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Serializer\Exception\ExceptionInterface;
use Symfony\Component\Serializer\Normalizer\AbstractNormalizer;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;

/**
 * Class ConfigurationController
 *
 * @package Src\Controller\App
 * @Route("/configurations")
 */
class ConfigurationsController extends AbstractController
{
    /**
     * @Route(
     *     path="/bpx",
     *     methods={"GET"}
     * )
     * @param NormalizerInterface $normalizer
     *
     * @return JsonResponse
     * @throws ExceptionInterface
     */
    public function getATEConfigurations(
        NormalizerInterface $normalizer
    )
    {
        $user = $this->getUser();
        $pbxConfig = $user->getPbxConfig();

        if (!$pbxConfig instanceof UserPBXConfig) {
            $pbxConfig = new UserPBXConfig();
            $pbxConfig->setDisplayName("");
            $pbxConfig->setServer("");
            $pbxConfig->setPort(0);
            $pbxConfig->setLogin("");
            $pbxConfig->setPassword("");
        }

        $ateConfigNormalized = $normalizer->normalize($pbxConfig, "json", [
            AbstractNormalizer::ATTRIBUTES => [
                "displayName",
                "server",
                "port",
                "login",
                "password"
            ]
        ]);

        $this->logInfo(LogActionType::CONFIGURATIONS_GETATECONFIGURATIONS);

        return $this->json($ateConfigNormalized);
    }


    /**
     * @Route(
     *     path="/bpx",
     *     methods={"PUT"}
     * )
     * @param Request                $request
     * @param EntityManagerInterface $manager
     *
     * @return Response
     */
    public function putATEConfigurations(Request $request, EntityManagerInterface $manager): Response
    {
        /** @var User $currentUser */
        $currentUser = $this->getUser();

        $ateConfig = $currentUser->getPbxConfig();

        $isNew = false;
        if (!$ateConfig instanceof UserPBXConfig) {
            $ateConfig = new UserPBXConfig();
            $ateConfig->setUser($currentUser);
            $isNew = true;
        }

        $ateConfig->setLogin($request->get("login"));
        $ateConfig->setPassword($request->get("password"));
        $ateConfig->setServer($request->get("server"));
        $ateConfig->setPort($request->get("port"));
        $ateConfig->setDisplayName($request->get("display_name"));

        if ($isNew) {
            $manager->persist($ateConfig);
        }

        $manager->flush();

        $this->logInfo(LogActionType::CONFIGURATIONS_PUTATECONFIGURATIONS);

        return new Response("", Response::HTTP_NO_CONTENT);
    }
}
