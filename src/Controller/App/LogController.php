<?php

namespace Src\Controller\App;

use Src\Classes\AbstractController;
use Src\Repository\LogRepository;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Serializer\Exception\ExceptionInterface;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;

/**
 * Class LogController
 *
 * @package Src\Controller\App
 * @Route("/logs")
 */
class LogController extends AbstractController
{

    /**
     * @Route(
     *     path="/",
     *     methods={"GET"}
     * )
     * @param Request             $request
     * @param LogRepository       $logRepository
     * @param NormalizerInterface $normalizer
     *
     * @return JsonResponse
     * @throws ExceptionInterface
     */
    public function getLogs(
        Request $request,
        LogRepository $logRepository,
        NormalizerInterface $normalizer
    ): JsonResponse
    {

        $paginator = $logRepository->findByActionAndDetails(
            $request->get("action", ""),
            $request->get("params", []),
            $request->get("offset", 0),
            $request->get("count", 100)
        );

        $logs = $paginator->getQuery()->getResult();

        $logsNormalized = $normalizer->normalize($logs, null);

        return $this->json([
            "meta" => [
                "count" => $paginator->count()
            ],
            "data" => $logsNormalized
        ]);
    }


}
