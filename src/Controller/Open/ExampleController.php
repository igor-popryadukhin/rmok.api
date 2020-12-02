<?php


namespace Src\Controller\Open;


use Src\Classes\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Annotation\Route;

/**
 * Class ExampleController
 * @package Src\Controller\Open
 */
class ExampleController extends AbstractController
{

	/**
	 * @Route(
	 *   path="/"
	 * )
	 * @return JsonResponse
	 */
    public function test()
    {
    	$org = $this->getCurrentOrganization();
    	return $this->json(["ok" => true]);
    }
}
