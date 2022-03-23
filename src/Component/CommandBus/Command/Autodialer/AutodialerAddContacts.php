<?php

namespace App\Component\CommandBus\Command\Autodialer;

use App\Component\CommandBus as CommandBus;
use App\Component\CommandBus\Input\InputInterface;
use App\Entity as Entity;
use App\Exception\Http\NotFoundException;
use Doctrine\Common\Collections\Criteria;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\{Validator\Constraints as Assert};

/**
 * Добавляет контакты в автодозвон.
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class AutodialerAddContacts extends CommandBus\AbstractCommand
    implements
    CommandBus\CommandBusHandleInterface,
    CommandBus\CommandBusValidator
{
    private \DateTime $currentDateTimeUTC;

    /**
     * @param \Doctrine\ORM\EntityManagerInterface $entityManager
     *
     * @throws \Exception
     */
    public function __construct(
        private EntityManagerInterface $entityManager
    )
    {
        $this->currentDateTimeUTC = new \DateTime("now", new \DateTimeZone("UTC"));
    }

    /**
     * @param \App\Component\CommandBus\Input\InputInterface $input
     *
     * @throws \App\Exception\Http\BadRequestException
     */
    public function validate(InputInterface $input)
    {
        $violations = $this->validator
            ->validate(
                $input->getParameters(),
                new Assert\Collection([
                    "fields" => [
                        "autodialer_id" => [
                            new Assert\Positive()
                        ],
                        "contact_ids" => [
                            new Assert\Required(),
                            new Assert\Type("array"),
                            new Assert\Count([
                                "min" => 1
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
     * @param \App\Component\CommandBus\Input\InputInterface   $input
     * @param \App\Component\CommandBus\Output\OutputInterface $output
     *
     * @return void
     * @throws \App\Exception\Http\NotFoundException
     */
    public function handle(CommandBus\Input\InputInterface $input, CommandBus\Output\OutputInterface $output)
    {

        $autodialer = $this->entityManager->getRepository(Entity\Autodialer::class)
            ->find($input->getParameter("autodialer_id"));

        if (!$autodialer instanceof Entity\Autodialer) {
            throw new NotFoundException("Autodialer not found");
        }

        $iterator = $this->entityManager
            ->getRepository(Entity\Contact::class)
            ->toIterable(Criteria::create()
                ->andWhere(Criteria::expr()->in("id", $input->getParameter("contact_ids"))));

        while ($iterator->valid()) {
            /** @var \App\Entity\Contact $contact */
            $contact = $iterator->current();

            $this->insertIgnore(
                $autodialer->getId(),
                $contact->getId(),
                $autodialer->getMaximumAttempts()
            );

            $iterator->next();

            unset($contact);
        }

        $this->makeSystemNotification($this->getUser(), "Добавлены контакты в автодозвон");
    }


    /**
     * Добавляет новые контакты в автодозвон, игнорируя существующие контакты.
     *
     * @param int $autodialerId
     * @param int $contactId
     * @param int $attempts
     *
     * @return void
     * @throws \Doctrine\DBAL\Exception
     */
    private function insertIgnore(
        int $autodialerId,
        int $contactId,
        int $attempts
    ): void
    {
        $sql = "insert ignore  into autodialers_calls (
                    autodialer_id, 
                    contact_id, 
                    created_at, 
                    attempts_left
                ) 
                values (
                    :autodialer_id, 
                    :contact_id, 
                    :created_at, 
                    :attempts_left
                );";

        $this->entityManager
            ->getConnection()
            ->executeQuery($sql, [
                "autodialer_id" => $autodialerId,
                "contact_id" => $contactId,
                "created_at" => $this->currentDateTimeUTC?->format("Y-m-d H:i:s") ?? null,
                "attempts_left" => $attempts,
            ]);
    }

    /**
     * @param \App\Entity\User $user
     * @param string           $message
     *
     * @return void
     */
    private function makeSystemNotification(Entity\User $user, string $message): void
    {
        $notification = new Entity\Notification($user, $message);
        $notification->setIcon("mdi-check-circle-outline");

        $this->entityManager->persist($notification);
    }
}