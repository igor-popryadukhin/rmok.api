<?php

namespace Src\Controller\App;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Annotation\Route;

/**
 * Class DatabaseController
 * @package Src\Controller\App
 * @Route("/database")
 */
class DatabaseController extends AbstractController
{
    /**
     * @Route(
     *     path="/countries/codes",
     *     methods={"GET"}
     * )
     * @return JsonResponse
     */
    public function getCountryCodes()
    {
        $codes = file_get_contents($this->getParameter("app.project_dir") . "/static/country-codes.json");
        return $this->json(json_decode($codes, true));
    }
}
