<?php

namespace App\Controller\App;

use App\Classes\AbstractController;
use App\DBAL\LogActionType;
use App\Repository\CountryRepository;
use App\Repository\TimeZoneRepository;
use Psr\Cache\CacheItemInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Serializer\Exception\ExceptionInterface;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;
use Symfony\Contracts\Cache\CacheInterface;

/**
 * Class DatabaseController
 *
 * @package App\Controller\App
 * @Route("/database")
 */
class DatabaseController extends AbstractController
{
    /**
     * Возвращает список стран.
     *
     * @Route(
     *     path="/countries",
     *     methods={"GET"}
     * )
     * @param CountryRepository   $countryRepository
     * @param NormalizerInterface $normalizer
     *
     * @return JsonResponse
     * @throws ExceptionInterface
     */
    public function getCountries(
        CountryRepository $countryRepository,
        NormalizerInterface $normalizer
    ): JsonResponse
    {
        $countries = $countryRepository->findBy(["code" => ["RU", "KZ", "UA", "UZ", "KG", "BY"]], ['name' => 'ASC']);
        $countriesNormalized = $normalizer->normalize($countries);
        return $this->json($countriesNormalized);
    }

    /**
     * @Route(
     *     path="/countries/codes",
     *     methods={"GET"}
     * )
     * @return JsonResponse
     */
    public function getCountryCodes()
    {
        $this->logInfo(LogActionType::DATABASE_GETCOUNTRYCODES);

        $codes = file_get_contents($this->getParameter("app.project_dir") . "/static/country-codes.json");
        return $this->json(json_decode($codes, true));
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
                $timeZone[] = [
                    "id" => $timeZone->getId(),
                    "name" => $timeZone->getName(),
                    "name2" => $timeZone->getName2(),
                    "offset" => $timeZone->getOffset(),
                ];
            }
            return $normalized;
        }));
    }
}
