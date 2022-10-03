<?php

namespace App\Component\CommandBus\Command\Autodialer;

use App\Component\CommandBus;
use App\Entity;
use App\Exception\Http;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\ConstraintViolationListInterface;

/**
 * Создаёт параметры "автодозвона".
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class AutodialerCreate extends CommandBus\AbstractCommand implements CommandBus\CommandBusHandleInterface, CommandBus\CommandBusValidator
{
    public function validate(CommandBus\Input\InputInterface $input): ConstraintViolationListInterface
    {
        return $this->validator
            ->validate(
                $input->getParameters(),
                new Assert\Collection([
                    'fields' => [
                        'project_id' => [
                            new Assert\Positive(),
                        ],
                    ],
                ])
            );
    }

    public function handle(CommandBus\Input\InputInterface $input, CommandBus\Output\OutputInterface $output)
    {
        if ($this->exists($input->getParameter('project_id'))) {
            throw new Http\ConflictException('Project is already in use');
        }

        $project = $this
            ->getRepository(Entity\Project::class)
            ->find($input->getParameter('project_id'));

        if (!$project instanceof Entity\Project) {
            throw new Http\InternalServerError('The project is not available');
        }

        $autodialer = new Entity\Autodialer(
            name: '', // TODO: Name?
            project: $project
        );

        // Извлечь доступные системные статусы
        $statuses = $this->getEntityManager()->getRepository(Entity\AutodialerSystemStatus::class)->getAll();

        if (0 === count($statuses)) {
            throw new Http\InternalServerError('No statuses available');
        }

        foreach ($statuses as $systemStatus) {
            $setting = new Entity\AutodialerCallResultProcessingRule($autodialer, $systemStatus);
            $setting->setAction('call_back_via');
            $autodialer->getCallsProcessingrules()
                ->add($setting);
        }

        $this->getEntityManager()->persist($autodialer);
        $this->getEntityManager()->flush();

        $output->write([
            'id' => $autodialer->getId(),
        ]);
    }

    public function exists(int $id): bool
    {
        return $this->entityManager
                ->getRepository(Entity\Autodialer::class)
                ->findOneBy([
                    'project' => $id,
                ]) instanceof Entity\Autodialer;
    }
}
