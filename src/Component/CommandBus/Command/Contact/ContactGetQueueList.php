<?php


namespace Src\Component\CommandBus\Command\Contact;


use Doctrine\ORM\Tools\Pagination\Paginator;
use Src\Component\CommandBus\AbstractCommand;
use Src\Component\CommandBus\CommandBusHandleInterface;
use Src\Component\CommandBus\CommandBusValidator;
use Src\Component\CommandBus\Input\InputInterface;
use Src\Component\CommandBus\Output\OutputInterface;
use Src\Entity as Entity;
use Symfony\Component\Validator\Constraints as Assert;

/**
 *
 */
class ContactGetQueueList extends AbstractCommand
    implements CommandBusHandleInterface, CommandBusValidator
{
    /**
     *
     * @param InputInterface $input
     *
     * @return void
     * @throws \Src\Exception\Http\BadRequestException
     */
    public function validate(InputInterface $input)
    {
        $violations = $this->validator
            ->validate(
                $input->getParameters(),
                new Assert\Collection([
                    "fields" => [
                        "owner_id" => [
                            new Assert\Required(),
                            new Assert\Positive(),
                        ],
                        "project_id" => [
                            new Assert\Required(),
                            new Assert\Positive(),
                        ],
                        "offset" => [
                            new Assert\Optional([
                                new Assert\PositiveOrZero(),
                            ])
                        ],
                        "count" => [
                            new Assert\Optional([
                                new Assert\Positive(),
                            ])
                        ]
                    ]
                ])
            );

        if (count($violations) > 0) {
            $this->throwBadRequest($violations);
        }
    }

    /**
     * @param InputInterface                                   $input
     * @param \Src\Component\CommandBus\Output\OutputInterface $output
     *
     * @throws \Symfony\Component\Serializer\Exception\ExceptionInterface
     */
    public function handle(InputInterface $input, OutputInterface $output)
    {
        $paginator = $this->findContacts($input);

        $output->write([
            "meta" => [
                "count" => $paginator->count()
            ],
            "data" => $this->normalizer->normalize($paginator->getQuery()->getResult())
        ]);
    }

    /**
     * @param \Src\Component\CommandBus\Input\InputInterface $input
     *
     * @return \Doctrine\ORM\Tools\Pagination\Paginator
     */
    private function findContacts(InputInterface $input): Paginator
    {
        $qb = $this
            ->getEntityManager()
            ->createQueryBuilder()
            ->select("NEW Src\DTO\ContactItemQueueDTO(
                c.id,
                TRIM(CONCAT_WS(' ', c.last_name, c.first_name, c.middle_name)),
                last_status.id,
                last_status.name,
                last_status_group.color,
                c.timezone,
                c.last_call_at,
                c.created_at,
                c.region,
                c.city,
                c.address,
                c.weight,
                c.weight_color
            )")
            ->from(Entity\Contact::class, "c");

        $qb = $qb->leftJoin("c.last_status", "last_status");
        $qb = $qb->leftJoin("last_status.group", "last_status_group");

        $qb = $qb->andWhere($qb->expr()->isNotNull("c.weight"));
        $qb = $qb->andWhere("c.owner = :owner_id")
            ->setParameter("owner_id", $this->getUser()->getId());
        $qb = $qb->andWhere("c.project = :project_id")
            ->setParameter("project_id", $this->getUser()->getProject()->getId());

        $qb = $qb->orderBy("c.weight", "DESC");
        // $qb = $qb->addOrderBy("c.last_call_at", "ASC");

        $qb = $qb->setFirstResult($input->getParameter("offset", 0));
        $qb = $qb->setMaxResults($input->getParameter("count", 10));

        return (new Paginator($qb->getQuery()))
            ->setUseOutputWalkers(false);
    }
}
