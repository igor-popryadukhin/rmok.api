<?php

namespace App\Component\CommandBus\Command\Contact;

use App\Component\CommandBus;
use App\Entity;
use App\Entity\ContactHistory;
use App\Service;
use DateTimeInterface;
use Exception;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\ConstraintViolationListInterface;

/**
 * Получить историю контакта по идентификатору.
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class ContactGetContactHistoryById extends CommandBus\AbstractCommand implements CommandBus\CommandBusHandleInterface, CommandBus\CommandBusValidator
{
    use MatchAgainst;

    public function __construct(
        private readonly Service\ContactHistoryService $contactHistoryService
    ) {
    }

    public function validate(CommandBus\Input\InputInterface $input): ConstraintViolationListInterface
    {
        return $this->validator
            ->validate(
                $input->getParameters(),
                new Assert\Collection([
                    'fields' => [
                        'id' => [
                            new Assert\Required(),
                            new Assert\Positive(),
                        ],
                        'offset' => [
                            new Assert\Optional([
                                new Assert\PositiveOrZero(),
                            ]),
                        ],
                        'count' => [
                            new Assert\Optional([
                                new Assert\Positive(),
                            ]),
                        ],
                    ],
                ])
            );
    }

    public function handle(CommandBus\Input\InputInterface $input, CommandBus\Output\OutputInterface $output)
    {
        $paginator = $this->contactHistoryService->getContactHistoryByContactId(
            id: $input->getParameter('id'),
            offset: $input->getParameter('offset', 0),
            count: $input->getParameter('count', 10)
        );

        $output->write([
            'meta' => [
                'count' => $paginator->count(),
            ],
            'data' => array_map(fn ($item) => $this->normalize($item), $paginator->getQuery()->getResult()),
        ]);
    }

    /**
     * @param ContactHistory $contactHistory
     */
    public function normalize(Entity\ContactHistory $contactHistory): ?array
    {
        $normalized = [
            'id' => $contactHistory->getId(),
            'direction' => $contactHistory->getDirection(),
            'comment' => $contactHistory->getComment(),
            'originator' => $contactHistory->getOriginator(),
            'cause' => $contactHistory->getCause(),
            'audio_recording_id' => $contactHistory->getAudioRecordingId(),
            'type' => $contactHistory->getType(),
            'target' => $contactHistory->getTarget(),
            'call_start_time' => $contactHistory->getCallStartTime(),
            'call_end_time' => $contactHistory->getCallEndTime(),
            'created_at' => $contactHistory->getCreatedAt(),
        ];

        $normalized['owner'] = null;
        try {
            $owner = $contactHistory->getOwner();
            if ($owner instanceof Entity\User) {
                $normalized['owner']['id'] = $owner->getId();
                $normalized['owner']['first_name'] = $owner->getFirstName();
                $normalized['owner']['last_name'] = $owner->getLastName();
                $normalized['owner']['middle_name'] = $owner->getMiddleName();
                $normalized['owner']['full_name'] = $owner->getFullName();
            }
        } catch (Exception $exception) {
            $normalized['owner'] = null;
        }

        $status = $contactHistory->getStatus();

        $normalized['status'] = null;
        try {
            if ($status instanceof Entity\Status) {
                $normalized['status']['id'] = $status->getId();
                $normalized['status']['name'] = $status->getName();
                $normalized['status']['color'] = $status->getGroup()->getColor();
            }
        } catch (Exception $exception) {
            $normalized['status'] = null;
        }

        // Контакт

        $contact = $contactHistory->getContact();

        $normalized['contact'] = null;
        if ($contact instanceof Entity\Contact) {
            $normalized['contact']['id'] = $contact->getId();
            $normalized['contact']['owner_id'] = $contact->getOwner()->getId();
            $normalized['contact']['first_name'] = $contact->getFirstName();
            $normalized['contact']['last_name'] = $contact->getLastName();
            $normalized['contact']['middle_name'] = $contact->getMiddleName();
            $normalized['contact']['name'] = $contact->getFullName();
            $normalized['contact']['full_name'] = $contact->getFullName();
            $normalized['contact']['city'] = $contact->getCity();
        }

        // Проект
        $project = $contactHistory->getProject();

        $normalized['project'] = null;
        try {
            if ($project instanceof Entity\Project) {
                $normalized['project']['id'] = $project->getId();
                $normalized['project']['name'] = $project->getName();
                $normalized['project']['description'] = $project->getDescription();
                $normalized['project']['statuses'] = $project->getStatuses()
                    ->map(function (Entity\StatusGroup $statusGroup) {
                        return [
                            'id' => $statusGroup->getId(),
                            'name' => $statusGroup->getName(),
                            'color' => $statusGroup->getColor(),
                            'children' => $statusGroup->getStatuses(),
                        ];
                    });
            }
        } catch (Exception $exception) {
            $normalized['contact'] = null;
        }

        // Автодозвон
        $autodialer = $contactHistory->getAutodialer();

        $normalized['autodialer'] = null;
        if ($autodialer instanceof Entity\Autodialer) {
            $normalized['autodialer']['id'] = $autodialer->getId();
            $normalized['autodialer']['name'] = $autodialer->getName();
            $normalized['autodialer']['description'] = $autodialer->getDescription();
        }

        $normalized['call_duration'] = '00:00:00';
        if ($contactHistory->getCallStartTime() instanceof DateTimeInterface and $contactHistory->getCallEndTime()) {
            $seconds = $contactHistory->getCallEndTime()->getTimestamp() - $contactHistory->getCallStartTime()->getTimestamp();
            $normalized['call_duration'] = sprintf(
                '%02d:%02d:%02d',
                $seconds / 3600,
                $seconds / 60 % 60,
                $seconds % 60
            );
        }

        return $normalized;
    }
}
