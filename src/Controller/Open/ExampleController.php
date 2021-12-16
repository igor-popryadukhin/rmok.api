<?php


namespace App\Controller\Open;


use App\Classes\AbstractController;
use App\Exception\Http\BadRequestException;
use App\Validator\PropertyValidator\Constraints\PBXConfigScheme;
use App\Validator\PropertyValidator\PropertyValidator;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;

/**
 * Class ExampleController
 *
 * @package App\Controller\Open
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
