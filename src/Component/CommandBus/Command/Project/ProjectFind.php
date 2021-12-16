<?php

namespace App\Component\CommandBus\Command\Project;

use App\Component\CommandBus\AbstractCommand;
use App\Component\CommandBus\CommandBusHandleInterface;
use App\Component\CommandBus\CommandBusValidator;
use App\Component\CommandBus\Input\InputInterface;
use App\Component\CommandBus\Output\OutputInterface;
use App\Entity as Entity;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Поиск проектов.
 *
 * ProjectFind
 */
class ProjectFind extends AbstractCommand implements CommandBusHandleInterface, CommandBusValidator
{
    /**
     * @param InputInterface                                   $input
     * @param \App\Component\CommandBus\Output\OutputInterface $output
     */
    public function handle(InputInterface $input, OutputInterface $output)
    {
        /** @var \Doctrine\ORM\Tools\Pagination\Paginator $paginator */
        $paginator = $this->getRepository(Entity\Project::class)
            ->findProjects([
                "q" => $input->getParameter("q", ""),
                "member_id" => $input->getParameter("member_id", 0)
            ]);

        $paginator->getQuery()->setFirstResult($input->getParameter("offset", 0));
        $paginator->getQuery()->setMaxResults($input->getParameter("count", 50));

        $output->write($paginator);
    }

    /**
     * @param InputInterface $input
     *
     * @throws \App\Exception\Http\BadRequestException
     */
    public function validate(InputInterface $input)
    {
        $violations = $this->validator
            ->validate(
                $input->getParameters(),
                new Assert\Collection([
                    "q" => [
                        new Assert\Optional([
                            new Assert\Type("string")
                        ])
                    ],

                    "member_id" => [
                        new Assert\Optional([
                            new Assert\Positive()
                        ])
                    ],

                    "offset" => [
                        new Assert\Optional([
                            new Assert\PositiveOrZero()
                        ])
                    ],

                    "count" => [
                        new Assert\Optional([
                            new Assert\Positive()
                        ])
                    ]
                ])
            );

        if (count($violations) > 0) {
            $this->throwBadRequest($violations);
        }
    }
}