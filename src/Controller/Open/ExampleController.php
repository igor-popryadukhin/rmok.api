<?php


namespace Src\Controller\Open;


use Src\Classes\AbstractController;
use Src\Exception\Http\BadRequestException;
use Src\Validator\PropertyValidator\Constraints\PBXConfigScheme;
use Src\Validator\PropertyValidator\PropertyValidator;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;

/**
 * Class ExampleController
 *
 * @package Src\Controller\Open
 */
class ExampleController extends AbstractController
{

    /**
     * @Route(
     *   path="/"
     * )
     * @param Request           $request
     * @param PropertyValidator $requestValidator
     *
     * @return JsonResponse
     * @throws BadRequestException
     */
    public function test(
        Request $request,
        PropertyValidator $requestValidator
    )
    {
        $requestValidator->validate(
            $request->request->all() ?? $request->query->all(),
            PBXConfigScheme::class,
            true
        );
        return $this->json([
            "status" => "ok"
        ]);
    }
}
