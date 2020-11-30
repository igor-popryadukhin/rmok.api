<?php


namespace Src\Controller\Open;


use Src\Exception\Http\BadRequestException;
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
        $array = [
            'Actually, '=>' There ',
            'Are'=>'No',
            'Problems'=>',Really'
        ];
    	throw new BadRequestException('Has Error', '1984', null, $array);
    }
}
