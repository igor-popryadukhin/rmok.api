<?php

namespace Src\Component\CommandBus\Command\Autodialer;

use Src\Component\CommandBus as CommandBus;
use Src\Entity as Entity;
use Src\Exception\Http as Http;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Создаёт новый параметр "автодозвона"
 * 
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class AutodialerCreate extends CommandBus\AbstractCommand
    implements
    CommandBus\CommandBusHandleInterface,
    CommandBus\CommandBusValidator
{
    /**
     * @param \Src\Component\CommandBus\Input\InputInterface $input
     *
     * @return void
     * @throws \Src\Exception\Http\BadRequestException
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
     * @param \Src\Component\CommandBus\Input\InputInterface   $input
     * @param \Src\Component\CommandBus\Output\OutputInterface $output
     *
     * @return void
     * @throws \Src\Exception\Http\ConflictException
     * @throws \Src\Exception\Http\InternalServerError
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

        $params = new Entity\AutodialerParams($project);
        $this->getEntityManager()->persist($params);
        $this->getEntityManager()->flush();

        $output->write([
            "id" => $params->getId()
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
            ->getRepository(Entity\AutodialerParams::class)
            ->findOneBy([
                "project" => $id
            ]) instanceof Entity\AutodialerParams;
    }
}