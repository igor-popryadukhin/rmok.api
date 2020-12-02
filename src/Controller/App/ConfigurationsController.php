<?php

namespace Src\Controller\App;

use Doctrine\ORM\EntityManagerInterface;
use Src\Classes\AbstractController;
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
     * @return JsonResponse
     * @throws ExceptionInterface
     */
    public function getATEConfigurations(NormalizerInterface $normalizer)
    {
        /** @var User $user */
        $user = $this->getUser();
        $ateConfig = $user->getPbxConfig() ?? new UserPBXConfig();

        $ateConfigNormalized = $normalizer->normalize($ateConfig, "json", [
            AbstractNormalizer::ATTRIBUTES => [
                "displayName",
                "server",
                "port",
                "login",
                "password"
            ]
        ]);

        return $this->json($ateConfigNormalized);
    }


    /**
     * @Route(
     *     path="/bpx",
     *     methods={"PUT"}
     * )
     * @param Request $request
     * @param EntityManagerInterface $manager
     * @return Response
     */
    public function putATEConfigurations(Request $request, EntityManagerInterface $manager)
    {
        /** @var User $user */
        $user = $this->getUser();

        $ateConfig = $user->getPbxConfig();
        $ateConfig->setLogin($request->get("login"));
        $ateConfig->setPassword($request->get("password"));
        $ateConfig->setServer($request->get("server"));
        $ateConfig->setPort($request->get("port"));
        $ateConfig->setDisplayName($request->get("display_name"));

        $manager->flush();

        return new Response("", Response::HTTP_NO_CONTENT);
    }
}
