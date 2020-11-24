<?php


namespace Src\Controller\Open;


use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Routing\Annotation\Route;

/**
 * Class ExampleController
 * @package Src\Controller\App
 */
class ExampleController extends AbstractController
{

    /**
     * @Route(
     *   path="/"
     * )
     */
    public function authorization()
    {
    	return $this->json([
    		"message" => "Hello world"
		]);
    }
}
