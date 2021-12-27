<?php

namespace App\Controller\App;

use App\Classes\AbstractController;
use App\Repository\HandbookPermissionRepository;
use App\Repository\TimeZoneRepository;
use Psr\Cache\CacheItemInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;
use Symfony\Contracts\Cache\CacheInterface;

/**
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 * @Route("/handbooks")
 */
class HandbooksController extends AbstractController
{
    /**
     *
     * Список возможных разрешений
     *
     * @Route(
     *     path="/permissions",
     *     methods={"GET"}
     * )
     */
    public function all(
        HandbookPermissionRepository $handbookPermissionRepository,
        NormalizerInterface  $normalizer
    ): JsonResponse
    {
        return $this
            ->json($normalizer
                ->normalize(
                    $handbookPermissionRepository->findAll(),
                    null,
                    [
                        "id",
                        "name"
                    ]
                ));
    }

    /**
     * Список временных зон
     *
     * @Route(
     *     path="/timezones",
     *     methods={"GET"}
     * )
     * @param \App\Repository\TimeZoneRepository      $timeZoneRepository
     * @param NormalizerInterface                     $normalizer
     * @param \Symfony\Contracts\Cache\CacheInterface $appCache
     *
     * @return JsonResponse
     * @throws \Psr\Cache\InvalidArgumentException
     */
    public function getTimeZones(
        TimeZoneRepository  $timeZoneRepository,
        NormalizerInterface $normalizer,
        CacheInterface      $appCache
    ): JsonResponse
    {
        return $this->json($appCache->get("timezones", function (CacheItemInterface $item) use ($timeZoneRepository, $normalizer) {
            $item->expiresAfter(3600);

            $normalized = [];
            foreach ($timeZoneRepository->findAll() as $timeZone) {
                $normalized[] = [
                    "id" => $timeZone->getId(),
                    "name" => $timeZone->getName(),
                    "name_local" => $timeZone->getNameLocal(),
                    "offset_winter" => $timeZone->getOffsetWinter(),
                    "offset_summer" => $timeZone->getOffsetSummer(),
                    "offset_string" => $timeZone->getOffsetString(),
                ];
            }
            return $normalized;
        }));
    }
}
