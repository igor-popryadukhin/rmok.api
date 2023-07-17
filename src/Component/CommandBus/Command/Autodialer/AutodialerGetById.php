<?php

namespace App\Component\CommandBus\Command\Autodialer;

use App\Component\CommandBus;
use App\Entity;
use App\Exception\Http\NotFoundException;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\ConstraintViolationListInterface;

/**
 * Извлекает расширенную информацию о параметрах "автодозвона".
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class AutodialerGetById extends CommandBus\AbstractCommand implements CommandBus\CommandBusHandleInterface, CommandBus\CommandBusValidator
{
    public function validate(CommandBus\Input\InputInterface $input): ConstraintViolationListInterface
    {
        return $this->validator
            ->validate(
                $input->getParameters(),
                new Assert\Collection([
                    'fields' => [
                        'id' => [
                            new Assert\Required(),
                            new Assert\Positive(),
                        ],
                    ],
                ])
            );
    }

    /**
     * @param \App\Component\CommandBus\Input\InputInterface   $input
     * @param \App\Component\CommandBus\Output\OutputInterface $output
     *
     * @return void
     *
     * @throws \App\Exception\Http\NotFoundException
     */
    public function handle(CommandBus\Input\InputInterface $input, CommandBus\Output\OutputInterface $output)
    {
        $autodialer = $this->getRepository(Entity\Autodialer::class)
            ->find($input->getParameter('id'));

        if (!$autodialer instanceof Entity\Autodialer) {
            throw new NotFoundException('Autodialer not found');
        }

        $output->write($this->normalize($autodialer));
    }

    /**
     * @param \App\Entity\Autodialer $autodialer
     *
     * @return array
     */
    private function normalize(Entity\Autodialer $autodialer)
    {
        $normalized = [
            'id' => $autodialer->getId(),
            'name' => $autodialer->getName(),
            'status' => $autodialer->getStatus(),
            'mode' => $autodialer->getMode(),
            'pickup_timeout' => $autodialer->getPickupTimeout(),
            'max_calls_number' => $autodialer->getMaxCallsNumber(),
            'maximum_attempts' => $autodialer->getMaximumAttempts(),
            'project' => null,
            'calls_processing_rules_actions' => [
                [
                    'name' => 'Перезвонить не раньше',
                    'value' => 'call_back_not_earlier',
                ],
                [
                    'name' => 'Перезвонить через',
                    'value' => 'call_back_via',
                ],
            ],
            'calls_processing_rules' => $autodialer->getCallsProcessingrules()->map(function (Entity\AutodialerCallResultProcessingRule $e) {
                return [
                    'id' => $e->getId(),
                    'action' => $e->getAction(),
                    'attempts' => $e->getAttempts(),
                    'interval' => $e->getInterval(),
                    'status_code' => $e->getSystemStatusCode()->getCode(),
                    'status_name' => $e->getSystemStatusCode()->getName(),
                ];
            }),
            'queue_name' => $autodialer->getQueueName(),
            'description' => $autodialer->getDescription(),
            'summary' => [],
        ];

        if ($autodialer->getProject() instanceof Entity\Project) {
            $normalized['project'] = [
                'id' => $autodialer->getProject()->getId(),
                'name' => $autodialer->getProject()->getName(),
                'description' => $autodialer->getProject()->getDescription(),
            ];
        }

        return $normalized;
    }
}
