<?php

namespace App\Controller\Database;

use App\Classes\AbstractController;
use App\Repository\TimeZoneRepository;
use DateInterval;
use Psr\Cache\CacheItemInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;
use Symfony\Contracts\Cache\CacheInterface;

#[Route(path: '/database')]
class TimezoneController extends AbstractController
{
    /**
     * Временные зоны.
     */
    #[Route(
        path: '/time-zones',
        methods: ['GET']
    )]
    public function getTimezones(
        TimeZoneRepository $timeZoneRepository,
        NormalizerInterface $normalizer,
        CacheInterface $appCache
    ): JsonResponse {
        return $appCache->get('database-time-zones', function (CacheItemInterface $item) use ($timeZoneRepository, $normalizer) {
            $item->expiresAfter(new DateInterval('P1M'));

            return $this->json($normalizer->normalize($timeZoneRepository->findAll()));
        });
    }
}
