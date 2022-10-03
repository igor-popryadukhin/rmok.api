<?php

namespace App\Controller\Database;

use App\Controller\AbstractController;
use App\Repository\CountryRepository;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;

#[Route(path: '/database')]
class CountryController extends AbstractController
{
    /**
     * Возвращает список стран.
     */
    #[Route(
        path: '/countries',
        methods: ['GET']
    )]
    public function getCountries(
        CountryRepository $countryRepository,
        NormalizerInterface $normalizer
    ): JsonResponse {
        $countries = $countryRepository->findBy(['code' => ['RU', 'KZ', 'UA', 'UZ', 'KG', 'BY']], ['name' => 'ASC']);
        $countriesNormalized = $normalizer->normalize($countries);

        return $this->json($countriesNormalized);
    }

    /**
     * @return JsonResponse
     */
    #[Route(
        path: '/countries/codes',
        methods: ['GET']
    )]
    public function getCountryCodes()
    {
        $codes = file_get_contents($this->getParameter('app.project_dir').'/static/country-codes.json');

        return $this->json($codes);
    }
}
