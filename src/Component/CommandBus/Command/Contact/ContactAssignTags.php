<?php

namespace App\Component\CommandBus\Command\Contact;

use App\Component\CommandBus;
use App\Entity;
use Doctrine\Common\Collections\Criteria;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\ConstraintViolationListInterface;

class ContactAssignTags extends CommandBus\AbstractCommand implements CommandBus\CommandBusHandleInterface, CommandBus\CommandBusValidator
{
    public function validate(CommandBus\Input\InputInterface $input): ConstraintViolationListInterface
    {
        return $this->validator
            ->validate(
                $input->getParameters(),
                new Assert\Collection([
                    'fields' => [
                        'contact_ids' => [
                            new Assert\Required(),
                            new Assert\Type('array'),
                        ],
                        'tag_ids' => [
                            new Assert\Required(),
                            new Assert\Type('array'),
                        ],
                    ],
                ])
            );
    }

    public function handle(CommandBus\Input\InputInterface $input, CommandBus\Output\OutputInterface $output)
    {
        if ($this->entityManager->getFilters()->has('user_is_deleted')) {
            if ($this->entityManager->getFilters()->isEnabled('user_is_deleted')) {
                $this->entityManager->getFilters()->disable('user_is_deleted');
            }
        }

        $tags = $this->getTags($input->getParameter('tag_ids'));

        $iterator = $this->entityManager
            ->getRepository(Entity\Contact::class)
            ->toIterable(Criteria::create()
                ->andWhere(Criteria::expr()->in('id', $input->getParameter('contact_ids'))));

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
     * @return float|int|mixed|string
     */
    private function getTags(array $ids): mixed
    {
        $qb = $this->entityManager
            ->createQueryBuilder();

        return $qb->select('ct')
            ->from(Entity\ContactTag::class, 'ct')
            ->where($qb->expr()->in('ct.id', $ids))
            ->getQuery()
            ->getResult();
    }
}
