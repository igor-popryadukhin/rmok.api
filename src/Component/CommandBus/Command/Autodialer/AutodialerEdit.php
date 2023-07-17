<?php

namespace App\Component\CommandBus\Command\Autodialer;

use App\Component\CommandBus;
use App\DBAL\AutodialerModeType;
use App\Entity;
use App\Exception\Http;
use App\Service\SSEPublisherService;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\ConstraintViolationListInterface;

/**
 * Изменяет параметры "автодозвона".
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class AutodialerEdit extends CommandBus\AbstractCommand implements CommandBus\CommandBusHandleInterface, CommandBus\CommandBusValidator
{
    public function __construct(
        private SSEPublisherService $SSEPublisher
    ) {
    }

    public function validate(CommandBus\Input\InputInterface $input): ConstraintViolationListInterface
    {
        return $this->validator
            ->validate(
                $input->getParameters(),
                new Assert\Collection([
                    'fields' => [
                        'id' => [
                            new Assert\Positive(),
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
                        'description' => [
                            new Assert\Optional([]),
                        ],
                    ],
                ])
            );
    }

    public function handle(CommandBus\Input\InputInterface $input, CommandBus\Output\OutputInterface $output)
    {
        $autodialer = $this->getRepository(Entity\Autodialer::class)
            ->find($input->getParameter('id'));

        if (!$autodialer instanceof Entity\Autodialer) {
            throw new Http\NotFoundException('Params not found');
        }

        if ($input->hasParameter('project_id')) {
            $project = $this->getRepository(Entity\Project::class)->find($input->getParameter('project_id'));
            if ($project instanceof Entity\Project) {
                $autodialer->setProject($project);
            }
        }

        if ($input->hasParameter('pickup_timeout')) {
            $autodialer->setPickupTimeout($input->getParameter('pickup_timeout'));
        }

        if ($input->hasParameter('max_calls_number')) {
            $autodialer->setMaxCallsNumber($input->getParameter('max_calls_number'));
        }

        if ($input->hasParameter('maximum_attempts')) {
            $autodialer->setMaximumAttempts($input->getParameter('maximum_attempts'));
        }

        if ($input->hasParameter('mode')) {
            $autodialer->setMode($input->getParameter('mode'));
        }

        if ($input->hasParameter('queue_name')) {
            $autodialer->setQueueName($input->getParameter('queue_name'));
        }

        if ($input->hasParameter('description')) {
            $autodialer->setDescription($this->purifier->purify($input->getParameter('description')));
        }

        if ($input->hasParameter('calls_processing_rules')) {
            // Нахожу все связанные элементы...
            $callSettingsElements = $this->getEntityManager()->getRepository(Entity\AutodialerCallResultProcessingRule::class)
                ->findBy([
                    'id' => array_map(fn ($e) => $e['id'], $input->getParameter('calls_processing_rules')),
                ]);

            foreach ($callSettingsElements as $element) {
                foreach ($input->getParameter('calls_processing_rules') as $item) {
                    if ($element->getId() === (int) $item['id']) {
                        $element->setAction($item['action']);
                        $element->setAttempts($item['attempts']);
                        $element->setInterval($item['interval']);
                        break;
                    }
                }
            }
        }

        $this->getEntityManager()
            ->persist(
                new Entity\AutodialerJournal(
                    $autodialer,
                    $this->getUser(),
                    'Изменены параметры'
                )
            );

        $this->SSEPublisher->emitAdministration('autodialer-journal-change', []);

        $this->getEntityManager()->flush();
    }

    public function exists(int $id): bool
    {
        return $this->getEntityManager()
            ->getRepository(Entity\Autodialer::class)
            ->findOneBy([
                'project' => $id,
            ]) instanceof Entity\Autodialer;
    }
}
