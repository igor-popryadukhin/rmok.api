<?php

namespace App\Domain\Autodialer\Find;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\ConstraintViolationListInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

class Validator
{
    public function __construct(
        private ValidatorInterface $validator
    ) {
    }

    public function validateRequest(
        Request $request
    ): ConstraintViolationListInterface {
        return $this->validator
            ->validate(
                $request->request->all(),
                new Assert\Collection([
                    'fields' => [
                        'q' => [
                            new Assert\Optional([
                                new Assert\Type('string'),
                            ]),
                        ],
                        'offset' => [
                            new Assert\Optional([
                                new Assert\PositiveOrZero(),
                            ]),
                        ],
                        'count' => [
                            new Assert\Optional([
                                new Assert\Positive(),
                                new Assert\Length(['max' => 1000, 'min' => 1]),
                            ]),
                        ],
                    ],
                ])
            );
    }
}
