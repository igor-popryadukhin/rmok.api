<?php

namespace Src\Controller\App;

use Src\Classes\AbstractController;
use Src\Entity\Log;
use Src\Exception\Http\NotFoundException;
use Src\Repository\LogRepository;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Serializer\Exception\ExceptionInterface;
use Symfony\Component\Serializer\Normalizer\AbstractNormalizer;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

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
     * @param TranslatorInterface $translator
     *
     * @return JsonResponse
     * @throws ExceptionInterface
     */
    public function getLogs(
        Request $request,
        LogRepository $logRepository,
        NormalizerInterface $normalizer,
        TranslatorInterface $translator
    ): JsonResponse
    {

        $logs = $logRepository->findByActionAndDetails(
            $request->get("action", ""),
            $request->get("params", []),
            $request->get("offset", 0),
            $request->get("count", 100)
        );

        $logsNormalized = $normalizer->normalize($logs->getQuery()->getResult(), "json",  [AbstractNormalizer::ATTRIBUTES => [
            "id",
            "action",
            "ip",
            "userAgent",
            "startActionAt",
            "user" => ["first_name", "last_name"]],
            AbstractNormalizer::CALLBACKS => [
                // Названия действий в нормально виде
                "action" => function ($inner) use ($translator) {
                    return $translator->trans($inner);
            }]
        ]);

        return $this->json([
            "meta" => [
                "count" => $logs->count()
            ],
            "data" => $logsNormalized
        ]);
    }

    /**
     *
     * @Route(
     *     path="/{id}",
     *     requirements={"id": "\w+"},
     *     methods={"GET"}
     * )
     * @param string              $id
     * @param LogRepository       $logRepository
     * @param NormalizerInterface $normalizer
     * @param TranslatorInterface $translator
     *
     * @return JsonResponse
     * @throws ExceptionInterface
     * @throws NotFoundException
     */
    public function getLogById(
        string $id,
        LogRepository $logRepository,
        NormalizerInterface $normalizer,
        TranslatorInterface $translator
    ): JsonResponse
    {
        $log = $logRepository->find($id);

        if (!$log instanceof Log) {
            throw new NotFoundException("Log not found.", "log_not_found");
        }

        $logNormalized = $normalizer->normalize($log, "json", [
            AbstractNormalizer::CALLBACKS => [
                "action" => function ($inner) use ($translator) {
                    return $translator->trans($inner);
                }]
        ]);


        return $this->json($logNormalized);
    }


}
