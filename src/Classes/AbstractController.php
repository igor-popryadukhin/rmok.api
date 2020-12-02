<?php


namespace Src\Classes;


use Src\Entity\Organization;
use Src\Security\Open\JWTTokenStorage;

/**
 * Inherit this class to have additional functionality in your controller
 *
 * Class AbstractController
 * @package Src\Classes
 */
abstract class AbstractController extends \Symfony\Bundle\FrameworkBundle\Controller\AbstractController
{
	private JWTTokenStorage $JWTTokenStorage;

	/**
	 * AbstractController constructor.
	 * @param JWTTokenStorage $JWTTokenStorage
	 */
	public function __construct(JWTTokenStorage $JWTTokenStorage)
	{
		$this->JWTTokenStorage = $JWTTokenStorage;
	}

	/**
	 * @return object|Organization|null
	 */
	public function getCurrentOrganization()
	{
		return $this->getDoctrine()
			->getRepository(Organization::class)
			->find($this->JWTTokenStorage->get("organization_id"));
	}
}