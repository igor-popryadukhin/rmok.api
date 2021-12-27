<?php

namespace App\Component\CommandBus\Command\Autodialer;

use App\Component\CommandBus as CommandBus;
use App\Entity as Entity;
use App\Entity\AutodialerRepeatCallSettings;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Извлекает расширенную информацию о параметрах "автодозвона".
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class AutodialerGetById extends CommandBus\AbstractCommand
    implements
    CommandBus\CommandBusHandleInterface,
    CommandBus\CommandBusValidator
{
    /**
     * @param \App\Component\CommandBus\Input\InputInterface $input
     *
     * @return void
     * @throws \App\Exception\Http\BadRequestException
     */
    public function validate(CommandBus\Input\InputInterface $input)
    {
        $violations = $this->validator
            ->validate(
                $input->getParameters(),
                new Assert\Collection([
                    "fields" => [
                        "id" => [
                            new Assert\Required(),
                            new Assert\Positive()
                        ],
                    ]
                ])
            );


        if (count($violations) > 0) {
            $this->throwBadRequest($violations);
        }
    }

    /**
     * @param \App\Component\CommandBus\Input\InputInterface   $input
     * @param \App\Component\CommandBus\Output\OutputInterface $output
     *
     * @return void
     */
    public function handle(CommandBus\Input\InputInterface $input, CommandBus\Output\OutputInterface $output)
    {
        $autodialer = $this->getRepository(Entity\Autodialer::class)
            ->find($input->getParameter("id"));

        $output->write([
            "id" => $autodialer->getId(),
            "name" => $autodialer->getName(),
            "status" => $autodialer->getStatus(),
            "mode" => $autodialer->getMode(),
            "pickup_timeout" => $autodialer->getPickupTimeout(),
            "max_calls_number" => $autodialer->getMaxCallsNumber(),
            "maximum_attempts" => $autodialer->getMaximumAttempts(),
            "repeat_calls_settings_available_actions" => [
                [
                    "name" => "Перезвонить не раньше",
                    "value" => "call_back_not_earlier"
                ],
                [
                    "name" => "Перезвонить через",
                    "value" => "call_back_via"
                ]
            ],
            "repeat_calls_settings" => $autodialer->getRepeatCallsSettings()->map(function (AutodialerRepeatCallSettings $e) {
                return [
                    "id" => $e->getId(),
                    "action" => $e->getAction(),
                    "attempts" => $e->getAttempts(),
                    "interval" => $e->getInterval(),
                    "status_code" => $e->getSystemStatusCode()->getCode(),
                    "status_name" => $e->getSystemStatusCode()->getName(),
                ];
            }),
            "queue_name" => $autodialer->getQueueName(),
            "scenario_id" => ($autodialer->getScenario() instanceof Entity\Scenario) ? $autodialer->getScenario()->getId() : null,
            "description" => $autodialer->getDescription()
        ]);
    }
}
