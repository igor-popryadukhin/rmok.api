<?php

namespace App\Validator\PropertyValidator\Constraints;

use App\Validator\PropertyValidator\ConstraintBuilder;
use App\Validator\PropertyValidator\ConstraintInterface;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Class HistoryScheme
 *
 * @package App\Validator\PropertyValidator\Constraints
 */
class HistoryScheme implements ConstraintInterface
{

    /**
     * @param ConstraintBuilder $builder
     * @param null              $options
     */
    public function build(ConstraintBuilder $builder, $options = null)
    {
        // Что бы не вызывать конструктор много раз
        $timestampConstraints = [
            new Assert\Positive()
        ];

        $builder->add("start_timestamp", [
            new Assert\Optional([
                "constraints" => $timestampConstraints
            ])
        ])->add("end_timestamp", [
            new Assert\Optional([
                "constraints" => $timestampConstraints
            ])
        ])->add("session_start_time", [
            new Assert\Optional([
                "constraints" => $timestampConstraints
            ])
        ])->add("session_end_time", [
            new Assert\Optional([
                "constraints" => $timestampConstraints
            ])
        ])->add("type", [
            new Assert\NotBlank(),
            new Assert\Choice([
                "choices" => ["comment", "call", "mail"],
                "min" => 1,
                "max" => 1,
            ])
        ])->add("target", [
            new Assert\Optional([
                "constraints" => [
                    new Assert\Length(["max" => 100])
                ]
            ])
        ])->add("originator", [
            new Assert\Optional([
                "constraints" => [
                    new Assert\Choice([
                        "choices" => ["remote", "local"],
                        "min" => 1,
                        "max" => 1,
                    ])
                ]
            ])
        ])->add("cause", [
            new Assert\Optional([
                "constraints" => []
            ])
        ])->add("direction", [
            new Assert\NotBlank(),
            new Assert\Choice([
                "choices" => ["incoming", "incoming_canceled", "outgoing", "outgoing_canceled", "missed"],
                "min" => 1,
                "max" => 1,
            ])
        ])->add("comment", [
            new Assert\Optional([
                "constraints" => [
                    new Assert\Length(["max" => 3000])
                ]
            ])
        ])->add("audio_record_id", [
            new Assert\Optional()
        ])->add("status", [
            new Assert\Optional()
        ]);
    }
}