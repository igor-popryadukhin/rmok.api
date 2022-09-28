<?php

namespace App\Controller;

use App\Exception\Http\BadRequestException;
use App\Exception\Http\UnprocessableEntity;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\Persistence\ObjectRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\Validator\ConstraintViolationListInterface;

abstract class BaseController extends AbstractController
{
    protected function getEntityManager(): EntityManagerInterface
    {
        return $this->getDoctrine()->getManager();
    }

    /**
     * {@inheritDoc}
     */
    protected function getRepository(string $className): ObjectRepository
    {
        return $this->getEntityManager()->getRepository($className);
    }

    protected function createBadRequestException(ConstraintViolationListInterface $violations, string $message = 'Bad Request', $code = 'bad_request')
    {
        $errors = [];
        foreach ($violations as $violation) {
            $errors[] = [
                'property_name' => $violation->getPropertyPath(),
                'value' => $violation->getInvalidValue(),
                'message' => $violation->getMessage(),
                'code' => $violation->getCode(),
            ];
        }

        throw new BadRequestException($message, $code, $errors);
    }

    /**
     * @throws \App\Exception\Http\UnprocessableEntity
     */
    protected function createUnprocessableEntityException(string $message = 'Unprocessable entity')
    {
        throw new UnprocessableEntity($message);
    }
}
