<?php

namespace Src\Component\CommandBus\Command\ContactHistory;

use DateTime;
use Src\Component\CommandBus\AbstractCommand;
use Src\Component\CommandBus\CommandBusHandleInterface;
use Src\Component\CommandBus\CommandBusValidator;
use Src\Component\CommandBus\Input\InputInterface;
use Src\Component\CommandBus\Output\OutputInterface;
use Src\DBAL\ContactCallOriginatorType;
use Src\DBAL\ContactHistoryType;
use Src\Entity as Entity;
use Src\Exception\Http\BadRequestException;
use Src\Exception\Http\ForbiddenException;
use Src\Exception\Http\NotFoundException;
use Src\Message\ComputeQueue;
use Src\Message\ContactComputeQueue;
use Src\Service\QueueStrategyCompute;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Validator\Constraints as Assert;

/**
 *
 */
class ContactHistoryCreate extends AbstractCommand implements
    CommandBusHandleInterface,
    CommandBusValidator
{
    private QueueStrategyCompute $queueStrategyCompute;
    private MessageBusInterface $messageBus;

    /**
     * @param \Symfony\Component\Messenger\MessageBusInterface $messageBus
     * @param \Src\Service\QueueStrategyCompute                $queueStrategyCompute
     */
    public function __construct(
        MessageBusInterface $messageBus,
        QueueStrategyCompute $queueStrategyCompute
    )
    {
        $this->messageBus = $messageBus;
        $this->queueStrategyCompute = $queueStrategyCompute;
    }

    /**
     * @param InputInterface                                   $input
     * @param \Src\Component\CommandBus\Output\OutputInterface $output
     *
     * @throws \Src\Exception\Http\BadRequestException
     * @throws \Src\Exception\Http\ForbiddenException
     * @throws \Src\Exception\Http\NotFoundException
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

        $contactHistory = new Entity\ContactHistory();

        // Session time
        if ($input->getParameter("type") == ContactHistoryType::CALL) {
            if (!$input->hasParameter("session_start_time") or !$input->hasParameter("session_end_time")) {
                throw new BadRequestException("Falsch formulierte Anfrage");
            }
            $sessionStartTime = new DateTime();
            $sessionStartTime->setTimestamp($input->getParameter("session_start_time"));

            $sessionEndTime = new DateTime();
            $sessionEndTime->setTimestamp($input->getParameter("session_end_time"));

            $contactHistory->setSessionStartTime($sessionStartTime);
            $contactHistory->setSessionEndTime($sessionEndTime);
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

        $contactHistory->setContact($contact);
        $contactHistory->setCallStartTime($callStartTime);
        $contactHistory->setCallEndTime($callEndTime);
        $contactHistory->setType($input->getParameter("type"));
        $contactHistory->setOriginator($input->getParameter("originator", ContactCallOriginatorType::UNDEFINED));
        $contactHistory->setCause($input->getParameter("cause", 0));
        $contactHistory->setDirection($input->getParameter("direction"));
        $contactHistory->setTarget($input->getParameter("target"));
        $contactHistory->setComment($input->getParameter("comment"));
        $contactHistory->setOwner($this->getUser()); // Владелец записи.
        $contactHistory->setCreator($this->getUser()); // Создатель записи.
        $contactHistory->setUserGroup($this->getUser()->getGroup());
        $contactHistory->setAudioRecordingId($input->getParameter("audio_record_id"));
        $contactHistory->setOrganization($contact->getOrganization());
        $contactHistory->setProject($contact->getProject()); // Устанавливаю проект контакта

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
     * @throws \Src\Exception\Http\BadRequestException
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