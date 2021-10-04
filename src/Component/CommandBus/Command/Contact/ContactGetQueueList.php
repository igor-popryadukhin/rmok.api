<?php


namespace Src\Component\CommandBus\Command\Contact;


use DateTime;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Exception;
use Psr\Log\LoggerInterface;
use Src\Component\CommandBus\AbstractCommand;
use Src\Component\CommandBus\CommandBusHandleInterface;
use Src\Component\CommandBus\CommandBusValidator;
use Src\Component\CommandBus\Input\InputInterface;
use Src\Component\CommandBus\Output\OutputInterface;
use Src\Entity as Entity;
use Src\Exception\Http\InternalServerError;
use Symfony\Component\Validator\Constraints as Assert;

/**
 *
 */
class ContactGetQueueList extends AbstractCommand
    implements CommandBusHandleInterface, CommandBusValidator
{
    private LoggerInterface $logger;

    /**
     * @param \Psr\Log\LoggerInterface $logger
     */
    public function __construct(LoggerInterface $logger)
    {
        $this->logger = $logger;
    }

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
     * @throws \Src\Exception\Http\InternalServerError
     */
    public function handle(InputInterface $input, OutputInterface $output)
    {
        try {
            $paginator = $this->findContacts($input);
        } catch (Exception $e) {
            $this->logger->critical($e->getMessage(), [
                "code" => $e->getCode(),
                "file" => $e->getFile(),
                "line" => $e->getLine(),
                "trace" => $e->getTrace()
            ]);
            throw new InternalServerError("При получении списка произошла ошибка!");
        }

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
     * @throws \Exception
     */
    private function findContacts(InputInterface $input): Paginator
    {
        $qb = $this
            ->getEntityManager()
            ->createQueryBuilder()
            ->select("NEW Src\DTO\ContactItemQueueDTO(
                contact.id,
                TRIM(CONCAT_WS(' ', contact.last_name, contact.first_name, contact.middle_name)),
                last_status.id,
                last_status.name,
                last_status_group.color,
                contact.timezone,
                contact.last_call_at,
                contact.created_at,
                contact.region,
                contact.city,
                contact.address,
                cq.weight,
                cq.color,
                cq.icon
            )")
            ->from(Entity\ContactsQueue::class, "cq");

        $qb = $qb->leftJoin("cq.contact", "contact");
        $qb = $qb->leftJoin("contact.last_status", "last_status");
        $qb = $qb->leftJoin("last_status.group", "last_status_group");

        // По владельцу
        $qb = $qb->andWhere("contact.owner = :owner_id")
            ->setParameter("owner_id", $this->getUser()->getId());
        // По проекту
        $qb = $qb->andWhere("contact.project = :project_id")
            ->setParameter("project_id", $this->getUser()->getProject()->getId());

        // Все контакты после visible_after
        $qb = $qb->andWhere("(cq.visible_after <= :visible_after or cq.visible_after is null)")
            ->setParameter("visible_after", new DateTime("now", $this->getUser()->getTimezone()));

        $qb = $qb->addOrderBy("cq.weight", "DESC"); // Сортирую по весу.
        $qb = $qb->addOrderBy("cq.visible_after", "DESC");

        $qb = $qb->setFirstResult($input->getParameter("offset", 0));
        $qb = $qb->setMaxResults($input->getParameter("count", 50));

        return (new Paginator($qb->getQuery()))
            ->setUseOutputWalkers(false); // Обходчик вывода не требуется.
    }
}
