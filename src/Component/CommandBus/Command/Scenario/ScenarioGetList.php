<?php

namespace App\Component\CommandBus\Command\Scenario;

use App\Component\CommandBus as CommandBus;
use App\Entity\Scenario;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Список сценариев.
 *
 */
class ScenarioGetList extends CommandBus\AbstractCommand
    implements
    CommandBus\CommandBusHandleInterface,
    CommandBus\CommandBusValidator
{
    /**
     * @param \App\Component\CommandBus\Input\InputInterface   $input
     * @param \App\Component\CommandBus\Output\OutputInterface $output
     *
     * @return void
     */
    public function handle(CommandBus\Input\InputInterface $input, CommandBus\Output\OutputInterface $output)
    {
        /** @var \App\Repository\ScenarioRepository $repository */
        // $repository = $this->getRepository(Scenario::class);
        // $paginator = $repository->getAllByOrganization($this->getUser()->getOrganization()->getId());

        $organization = $this->getUser()->getOrganization()->getId();

        $scenarios = $this->getRepository(Scenario::class)
            ->findBy([
                "organization" => $organization,
                "deleted_at" => null
            ],
                [
                    "id" => "DESC"
                ],
                $input->getParameter("count", 50),
                $input->getParameter("offset", 0)
            );

        $scenariosNormalized = [];
        foreach ($scenarios as $item) {
            $scenariosNormalized[] = $this->normalize($item);
        }

        $output->write([
            "meta" => [
                "count" => $this->getEntityManager()->getRepository(Scenario::class)
                    ->count([
                        "organization" => $organization,
                        "deleted_at" => null
                    ])
            ],
            "data" => $scenariosNormalized
        ]);
    }

    /**
     * @param \App\Entity\Scenario $object
     *
     * @return array
     */
    private function normalize(Scenario $object): array
    {
        $normalized = [
            "id" => $object->getId(),
            "name" => $object->getName(),
            "created_at" => $object->getCreatedAt()
        ];

        return $normalized;
    }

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
                        "offset" => [
                            new Assert\Optional([
                                new Assert\PositiveOrZero()
                            ])
                        ],
                        "count" => [
                            new Assert\Optional([
                                new Assert\Positive(),
                                new Assert\Length(["max" => 1000, "min" => 1])
                            ])
                        ],
                    ]
                ])
            );


        if (count($violations) > 0) {
            $this->throwBadRequest($violations);
        }
    }
}
