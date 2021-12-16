<?php

namespace App\Controller\App;

use App\Classes\AbstractController;
use App\DBAL\LogActionType;
use App\Repository\CountryRepository;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Serializer\Exception\ExceptionInterface;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;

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
     * Список таймзон
     *
     * @Route(
     *     path="/timezones",
     *     methods={"GET"}
     * )
     * @param NormalizerInterface $normalizer
     *
     * @return JsonResponse
     * @throws ExceptionInterface
     */
    public function getTimeZone(NormalizerInterface $normalizer): JsonResponse
    {
        $timezone = [
            [
                "name" => "+2 Калининград",
                "value" => "Europe/Kaliningrad"
            ],
            [
                "name" => "+3 Москва",
                "value" => "Europe/Moscow,Europe/Volgograd,Europe/Simferopol"
            ],
            [
                "name" => "+4 Самара",
                "value" => "Europe/Samara"
            ],
            [
                "name" => "+5 Екатеринбург",
                "value" => "Asia/Yekaterinburg"
            ],
            [
                "name" => "+6 Омск",
                "value" => "Asia/Omsk"
            ],
            [
                "name" => "+7 Красноярск",
                "value" => "Asia/Krasnoyarsk,Asia/Novokuznetsk"
            ],
            [
                "name" => "+8 Иркутск",
                "value" => "Asia/Irkutsk"
            ],
            [
                "name" => "+9 Якутск",
                "value" => "Asia/Yakutsk"
            ],
            [
                "name" => "+10 Владивосток",
                "value" => "Asia/Vladivostok"
            ],
            [
                "name" => "+11 Магадан",
                "value" => "Asia/Magadan,Asia/Srednekolymsk"
            ],
            [
                "name" => "+12 Камчатка",
                "value" => "Asia/Kamchatka,Asia/Anadyr"
            ],
        ];

        $timezoneNormalized = $normalizer->normalize($timezone);
        return $this->json($timezoneNormalized);
    }
}
