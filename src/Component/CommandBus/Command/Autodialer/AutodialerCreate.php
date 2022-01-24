<?php

namespace App\Component\CommandBus\Command\Autodialer;

use App\Component\CommandBus as CommandBus;
use App\Entity as Entity;
use App\Exception\Http as Http;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Создаёт параметры "автодозвона".
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class AutodialerCreate extends CommandBus\AbstractCommand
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
                        "project_id" => [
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
     * @throws \App\Exception\Http\ConflictException
     * @throws \App\Exception\Http\InternalServerError
     */
    public function handle(CommandBus\Input\InputInterface $input, CommandBus\Output\OutputInterface $output)
    {
        if ($this->exists($input->getParameter("project_id"))) {
            throw new Http\ConflictException("Project is already in use");
        }

        $project = $this
            ->getRepository(Entity\Project::class)
            ->find($input->getParameter("project_id"));

        if (!$project instanceof Entity\Project) {
            throw new Http\InternalServerError("The project is not available");
        }

        $autodialer = new Entity\Autodialer($project);

        // Извлечь доступные системные статусы
        $statuses = $this->getEntityManager()->getRepository(Entity\AutodialerSystemStatus::class)->getAll();

        if (count($statuses) === 0) {
            throw new Http\InternalServerError("No statuses available");
        }

        foreach ($statuses as $systemStatus) {
            $setting = new Entity\AutodialerRepeatCallSettings($autodialer, $systemStatus);
            $setting->setAction("call_back_via");
            $autodialer->getCallsProcessingrules()
                ->add($setting);
        }

        $this->getEntityManager()->persist($autodialer);
        $this->getEntityManager()->flush();

        $output->write([
            "id" => $autodialer->getId()
        ]);
    }

    /**
     * @param int $id
     *
     * @return bool
     */
    public function exists(int $id): bool
    {
        return $this->getEntityManager()
            ->getRepository(Entity\Autodialer::class)
            ->findOneBy([
                "project" => $id
            ]) instanceof Entity\Autodialer;
    }
}