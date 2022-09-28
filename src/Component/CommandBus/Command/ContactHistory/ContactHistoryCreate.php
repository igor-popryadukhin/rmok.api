<?php

namespace App\Component\CommandBus\Command\ContactHistory;

use App\Component\CommandBus;
use App\Component\CommandBus\Output\OutputInterface;
use App\DBAL\ContactCallCauseType;
use App\DBAL\ContactCallDirectionType;
use App\DBAL\ContactCallOriginatorType;
use App\DBAL\ContactHistoryType;
use App\Entity;
use App\Exception\Http\NotFoundException;
use DateTime;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\ConstraintViolationListInterface;

/**
 * Создаёт историю контакта.
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class ContactHistoryCreate extends CommandBus\AbstractCommand implements CommandBus\CommandBusHandleInterface, CommandBus\CommandBusValidator
{
    public function validate(CommandBus\Input\InputInterface $input): ConstraintViolationListInterface
    {
        return $this->validator
            ->validate(
                $input->getParameters(),
                new Assert\Collection([
                    'fields' => [
                        'contact_id' => [
                            new Assert\Required(),
                            new Assert\Positive(),
                        ],
                        'type' => [
                            new Assert\Optional([
                                new Assert\Choice([
                                    'multiple' => false,
                                    'min' => 1,
                                    'choices' => ContactHistoryType::toArray(),
                                ]),
                            ]),
                        ],
                        'originator' => [
                            new Assert\Optional([
                                new Assert\Choice([
                                    'multiple' => false,
                                    'min' => 1,
                                    'choices' => ContactCallOriginatorType::toArray(),
                                ]),
                            ]),
                        ],
                        'call_start_time' => [
                            new Assert\Optional([
                                new Assert\DateTime('Y-m-d\TH:i:s'),
                            ]),
                        ],
                        'call_end_time' => [
                            new Assert\Optional([
                                new Assert\DateTime('Y-m-d\TH:i:s'),
                            ]),
                        ],
                        'cause' => [
                            new Assert\Optional([
                                new Assert\NotBlank(),
                            ]),
                        ],
                        'direction' => [
                            new Assert\Required(),
                            new Assert\NotBlank(),
                            new Assert\Choice([
                                'choices' => ContactCallDirectionType::toArray(),
                                'min' => 1,
                                'multiple' => false,
                            ]),
                        ],
                        'target' => [
                            new Assert\Optional([]),
                        ],
                        'comment' => [
                            new Assert\Optional([]),
                        ],
                        'audio_record_id' => [
                            new Assert\Optional([]),
                        ],
                    ],
                ])
            );
    }

    public function handle(CommandBus\Input\InputInterface $input, OutputInterface $output)
    {
        $contact = $this->getRepository(Entity\Contact::class)
            ->find($input->getParameter('contact_id'));

        if (!$contact instanceof Entity\Contact) {
            throw new NotFoundException('Contact not found');
        }

        // Если нет проекта, установить текущий проект пользователя.
        if (is_null($contact->getProject()) && !is_null($this->getUser()->getProject())) {
            $contact->setProject($this->getUser()->getProject());
        }

        $contact->setUsed(true); // Помечаю, факт использования
        $contact->setLastCallAt(new DateTime()); // Устанавливаю дату и время последнего звонка

        $contactHistory = new Entity\ContactHistory(
            contact: $contact
        );
        $contactHistory->setOwner($this->getUser());
        $contactHistory->setProject($contact->getProject());

        if ($input->hasParameter('call_start_time') and $input->hasParameter('call_end_time')) {
            $contactHistory->setCallStartTime(DateTime::createFromFormat('Y-m-d\TH:i:s', $input->getParameter('call_start_time')));
            $contactHistory->setCallEndTime(DateTime::createFromFormat('Y-m-d\TH:i:s', $input->getParameter('call_end_time')));
        }

        $contactHistory->setType($input->getParameter('type'));
        $contactHistory->setOriginator($input->getParameter('originator', ContactCallOriginatorType::UNDEFINED));
        $contactHistory->setCause($input->getParameter('cause', ContactCallCauseType::UNKNOWN));
        $contactHistory->setDirection($input->getParameter('direction'));
        $contactHistory->setTarget($input->getParameter('target'));
        $contactHistory->setComment($input->getParameter('comment'));
        $contactHistory->setAudioRecordingId($input->getParameter('audio_record_id'));

        $this->getEntityManager()->persist($contactHistory);
        $this->getEntityManager()->flush();

        $output->write([
            'id' => $contactHistory->getId(),
        ]);
    }
}
