<?php

namespace App\Component\CommandBus\Command\ContactHistory;

use DateTime;
use App\Component\CommandBus\AbstractCommand;
use App\Component\CommandBus\CommandBusHandleInterface;
use App\Component\CommandBus\CommandBusValidator;
use App\Component\CommandBus\Input\InputInterface;
use App\Component\CommandBus\Output\OutputInterface;
use App\DBAL\ContactCallOriginatorType;
use App\DBAL\ContactHistoryType;
use App\Entity as Entity;
use App\Exception\Http\BadRequestException;
use App\Exception\Http\ForbiddenException;
use App\Exception\Http\NotFoundException;
use App\Message\ContactComputeQueue;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Создаёт историю контакта.
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class ContactHistoryCreate extends AbstractCommand implements
    CommandBusHandleInterface,
    CommandBusValidator
{
    /**
     * @param \Symfony\Component\Messenger\MessageBusInterface $messageBus
     * @param \App\Service\QueueStrategyCompute                $queueStrategyCompute
     */
    public function __construct(
        private MessageBusInterface  $messageBus
    )
    {}

    /**
     * @param InputInterface                                   $input
     * @param \App\Component\CommandBus\Output\OutputInterface $output
     *
     * @throws \App\Exception\Http\BadRequestException
     * @throws \App\Exception\Http\ForbiddenException
     * @throws \App\Exception\Http\NotFoundException
     */
    public function handle(InputInterface $input, OutputInterface $output)
    {
        $contact = $this->getRepository(Entity\Contact::class)
            ->find($input->getParameter("contact_id"));

        if (!$contact instanceof Entity\Contact) {
            throw new NotFoundException("Contact not found");
        }

        if (!$contact->getProject() instanceof Entity\Project) {
            throw new ForbiddenException(
                "У контакта нет проекта!",
                "require_set_project"
            );
        }

        $contact->setUsed(true); // Помечаю, факт использования
        $contact->setLastCallAt(new DateTime()); // Устанавливаю дату и время последнего звонка

        $contactHistory = new Entity\ContactHistory(
            contact: $contact
        );
        $contactHistory->setOwner($this->getUser());
        $contactHistory->setProject($contact->getProject());

        // Session time
        if ($input->getParameter("type") == ContactHistoryType::CALL) {
            if (!$input->hasParameter("session_start_time") or !$input->hasParameter("session_end_time")) {
                throw new BadRequestException("Incorrectly worded request");
            }
            $sessionStartTime = new DateTime();
            $sessionStartTime->setTimestamp($input->getParameter("session_start_time"));

            $sessionEndTime = new DateTime();
            $sessionEndTime->setTimestamp($input->getParameter("session_end_time"));

            $contactHistory->setSessionStartTime($sessionStartTime);
            $contactHistory->setSessionEndTime($sessionEndTime);
        }

        if ($input->getParameter("type") == ContactHistoryType::DIALOG_CLOSE) {
            // TODO Специфичные действия на закрытие диалога
        }

        if ($input->getParameter("type") == ContactHistoryType::DIALOG_OPEN) {
            // TODO Специфичные действия на открытие диалога
        }

        $callStartTime = null;
        $callEndTime = null;

        if ($input->hasParameter("start_timestamp") and $input->hasParameter("end_timestamp")) {
            // Объект Date, указывающий время начала сеанса звонка.
            $callStartTime = new DateTime();
            $callStartTime->setTimestamp($input->getParameter("start_timestamp", $callStartTime->getTimestamp()));

            // Объект Date, указывающий время окончания сеанса звонка.
            $callEndTime = new DateTime();
            $callEndTime->setTimestamp($input->getParameter("end_timestamp", $callEndTime->getTimestamp()));
        }

        $contactHistory->setCallStartTime($callStartTime);
        $contactHistory->setCallEndTime($callEndTime);
        $contactHistory->setType($input->getParameter("type"));
        $contactHistory->setOriginator($input->getParameter("originator", ContactCallOriginatorType::UNDEFINED));
        $contactHistory->setCause($input->getParameter("cause", 0));
        $contactHistory->setDirection($input->getParameter("direction"));
        $contactHistory->setTarget($input->getParameter("target"));
        $contactHistory->setComment($input->getParameter("comment"));
        $contactHistory->setAudioRecordingId($input->getParameter("audio_record_id"));

        $this->getEntityManager()->persist($contactHistory);
        $this->getEntityManager()->flush();

        // Вычисляю позицию в очереди.
        if ($contactHistory->getContact()->getOwner()->getProject() instanceof Entity\Project) {
            $message = new ContactComputeQueue($contactHistory->getContact()->getOwner()->getId());
            $message->setContactIds([$contactHistory->getContact()->getId()]);
            $this->messageBus->dispatch($message);
        }

        $output->write([
            "id" => $contactHistory->getId()
        ]);
    }

    /**
     * @param InputInterface $input
     *
     * @return void
     * @throws \App\Exception\Http\BadRequestException
     */
    public function validate(InputInterface $input)
    {
        $violations = $this->validator
            ->validate(
                $input->getParameters(),
                new Assert\Collection([
                    "fields" => [
                        "contact_id" => [
                            new Assert\Required(),
                            new Assert\Positive()
                        ],
                        "type" => [
                            new Assert\Optional([
                                new Assert\Choice([
                                    "multiple" => false,
                                    "min" => 1,
                                    "choices" => ContactHistoryType::toArray()
                                ])
                            ])
                        ],
                        "originator" => [
                            new Assert\Optional([
                                new Assert\Choice([
                                    "multiple" => false,
                                    "min" => 1,
                                    "choices" => ContactCallOriginatorType::toArray()
                                ])
                            ])
                        ],
                        "session_start_time" => [
                            new Assert\Optional([])
                        ],
                        "session_end_time" => [
                            new Assert\Optional([])
                        ],
                        "start_timestamp" => [
                            new Assert\Optional([])
                        ],
                        "end_timestamp" => [
                            new Assert\Optional([])
                        ],
                        "cause" => [
                            new Assert\Optional([
                                new Assert\NotBlank()
                            ])
                        ],
                        "direction" => [
                            new Assert\Optional([
                                new Assert\NotBlank()
                            ])
                        ],
                        "target" => [
                            new Assert\Optional([])
                        ],
                        "comment" => [
                            new Assert\Optional([])
                        ],
                        "audio_record_id" => [
                            new Assert\Optional([])
                        ],
                    ]
                ])
            );

        if (count($violations) > 0) {
            $this->throwBadRequest($violations);
        }
    }
}
