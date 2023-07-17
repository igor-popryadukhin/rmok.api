<?php

namespace App\Domain\Autodialer\Create;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\ConstraintViolationListInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

/**
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
final class Validator
{
    public function __construct(
        private ValidatorInterface $validator
    ) {
    }

    final public function validateRequest(
        Request $request
    ): ConstraintViolationListInterface {
        return $this->validator
            ->validate(
                $request->request->all(),
                new Assert\Collection([
                    'fields' => [
                        'name' => [
                            new Assert\Required(),
                            new Assert\Type('string'),
                            new Assert\Length([
                                'max' => 255,
                                'min' => 1,
                            ]),
                        ],
                        'project_id' => [
                            new Assert\Required(),
                            new Assert\Positive(),
                        ],
                    ],
                ])
            );
    }
}
