<?php

namespace App\Domain\Autodialer\Update;

use App\DBAL\AutodialerModeType;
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

    public function validateRequest(
        Request $request
    ): ConstraintViolationListInterface {
        return $this->validator
            ->validate(
                $request->request->all(),
                new Assert\Collection([
                    'fields' => [
                        'name' => [
                            new Assert\Optional([
                                new Assert\Required(),
                                new Assert\Type('string'),
                                new Assert\Length([
                                    'max' => 255,
                                    'min' => 1,
                                ]),
                            ]),
                        ],
                        'description' => [
                            new Assert\Optional([]),
                        ],
                        'project_id' => [
                            new Assert\Optional([
                                new Assert\Positive(),
                            ]),
                        ],
                        'pickup_timeout' => [
                            new Assert\Optional([
                                new Assert\Positive(),
                            ]),
                        ],
                        'max_calls_number' => [
                            new Assert\Optional([
                                new Assert\Positive(),
                            ]),
                        ],
                        'mode' => [
                            new Assert\Optional([
                                new Assert\Required(
                                    new Assert\Choice([
                                        'choices' => AutodialerModeType::toArray(),
                                        'multiple' => false,
                                    ])
                                ),
                            ]),
                        ],
                        'maximum_attempts' => [
                            new Assert\Optional([
                                new Assert\Positive(),
                            ]),
                        ],
                        'calls_processing_rules' => [
                            new Assert\Optional(),
                        ],
                        'queue_name' => [
                            new Assert\Optional(),
                        ],
                    ],
                ])
            );
    }
}
