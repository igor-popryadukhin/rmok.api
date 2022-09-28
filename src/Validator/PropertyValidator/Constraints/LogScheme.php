<?php

namespace App\Validator\PropertyValidator\Constraints;

use App\Validator\PropertyValidator\ConstraintBuilder;
use App\Validator\PropertyValidator\ConstraintInterface;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

/**
 * Class LogScheme.
 */
class LogScheme implements ConstraintInterface
{
    public function build(ConstraintBuilder $builder, $options = null)
    {
        $builder->add('creator_id', [
            new Assert\Optional([
                'constraints' => [
                    new Assert\PositiveOrZero(),
                ],
            ]),
        ]);

        $builder->add('action', [
            new Assert\Optional(),
        ]);

        $builder->add(
            'http_method',
            [
                new Assert\Optional([
                    'constraints' => [
                        new Assert\Choice([
                            'choices' => ['GET', 'POST', 'PUT', 'PATCH', 'DELETE'],
                            'multiple' => false,
                        ]),
                    ],
                ]),
            ]
        );

        $builder->add('log_created_at', [
            new Assert\Optional([
                'constraints' => [
                    new Assert\Positive(),
                ],
            ]),
        ]);

        $builder->add('period', [
            new Assert\Optional([
                'constraints' => [
                    new Assert\Callback([
                        'callback' => function ($object, ExecutionContextInterface $context) {
                            if (1 == preg_match("/\d+,\d+$/s", $object)) {
                                return;
                            } elseif (1 == preg_match("/\d+$/s", $object)) {
                                return;
                            }

                            $context
                                ->buildViolation('Invalid parameter value, only allowed: params')
                                ->setParameter('params', "\d+,\d+|\d+ pattern")
                                ->addViolation();
                        },
                    ]),
                ],
            ]),
        ]);

        $builder->add('offset', [
            new Assert\Optional([
                'constraints' => [
                    new Assert\PositiveOrZero(),
                ],
            ]),
        ]);

        $builder->add('count', [
            new Assert\Optional([
                'constraints' => [
                    new Assert\Positive(),
                ],
            ]),
        ]);
    }
}
