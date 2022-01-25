<?php


namespace App\Component\CommandBus\Command\Contact;


use App\Component\CommandBus\AbstractCommand;
use App\Component\CommandBus\CommandBusHandleInterface;
use App\Component\CommandBus\CommandBusValidator;
use App\Component\CommandBus\Input\InputInterface;
use App\Component\CommandBus\Output\OutputInterface;
use App\Entity as Entity;
use App\Exception\Http\BadRequestException;
use Doctrine\Common\Collections\Criteria;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Validator\Constraints as Assert;


/**
 *
 */
class ContactAssignTags
    extends AbstractCommand
    implements CommandBusHandleInterface, CommandBusValidator
{
    public function __construct(
        private EntityManagerInterface $entityManager
    )
    {
    }

    /**
     *
     * @param InputInterface $input
     *
     * @return void
     * @throws BadRequestException
     */
    public function validate(InputInterface $input)
    {
        $violations = $this->validator
            ->validate(
                $input->getParameters(),
                new Assert\Collection([
                    "fields" => [
                        "contact_ids" => [
                            new Assert\Required(),
                            new Assert\Type("array"),
                        ],
                        "tag_ids" => [
                            new Assert\Required(),
                            new Assert\Type("array"),
                        ]
                    ]
                ])
            );


        if (count($violations) > 0) {
            $this->throwBadRequest($violations);
        }
    }

    /**
     * @param InputInterface  $input
     * @param OutputInterface $output
     *
     * @throws \Exception
     */
    public function handle(InputInterface $input, OutputInterface $output)
    {
        if ($this->entityManager->getFilters()->has("user_is_deleted")) {
            if ($this->entityManager->getFilters()->isEnabled("user_is_deleted")) {
                $this->entityManager->getFilters()->disable("user_is_deleted");
            }
        }

        $tags = $this->getTags($input->getParameter("tag_ids"));

        $iterator = $this->entityManager
            ->getRepository(Entity\Contact::class)
            ->toIterable(Criteria::create()
                ->andWhere(Criteria::expr()->in("id", $input->getParameter("contact_ids"))));

        while ($iterator->valid()) {
            /** @var \App\Entity\Contact $item */
            $item = $iterator->current();

            $item->getTags()->clear();

            foreach ($tags as $tag) {
                $item->getTags()->add($tag);
            }

            $iterator->next();
            unset($item);
        }

    }

    /**
     * @param array $ids
     *
     * @return float|int|mixed|string
     */
    private function getTags(array $ids): mixed
    {
        $qb = $this->entityManager
            ->createQueryBuilder();

        return $qb->select("ct")
            ->from(Entity\ContactTag::class, "ct")
            ->where($qb->expr()->in("ct.id", $ids))
            ->getQuery()
            ->getResult();
    }

}
