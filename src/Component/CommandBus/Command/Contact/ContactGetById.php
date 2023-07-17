<?php

namespace App\Component\CommandBus\Command\Contact;

use App\Component\CommandBus;
use App\DBAL\ContactDetailsType;
use App\Entity;
use App\Exception\Http\NotFoundException;
use App\Service;
use DateTimeInterface;
use Doctrine\Common\Collections\Criteria;
use Exception;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\ConstraintViolationListInterface;
use Throwable;

/**
 * Возвращает информацию о контакте по его идентификатору.
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class ContactGetById extends CommandBus\AbstractCommand implements CommandBus\CommandBusHandleInterface, CommandBus\CommandBusValidator
{
    use MatchAgainst;

    public function __construct(
        private readonly Service\ContactsTimezone $contactsTimezoneService,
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
                    ],
                ])
            );
    }

    public function handle(CommandBus\Input\InputInterface $input, CommandBus\Output\OutputInterface $output)
    {
        $contact = $this->getRepository(Entity\Contact::class)
            ->find($input->getParameter('id'));

        if (is_null($contact)) {
            throw new NotFoundException('Contact not fond');
        }

        $flush = false;

        if (is_null($contact->getContactDetailsDefault())) {
            /*
             * Назначаю номер телефона по умолчанию если не установлен.
             */
            $contact->setContactDetailsDefault(
                $contact->getContactDetails()
                    ->matching(
                        Criteria::create()
                        ->andWhere(Criteria::expr()
                            ->eq('type', ContactDetailsType::PHONE))
                    )->first()
            );

            $flush = true;
        }

        if (is_null($contact->getTimezone())) {
            try {
                $this->contactsTimezoneService->setTimeZone($contact);
            } catch (Exception $e) {
                $this->getLogger()->error($e->getMessage(), $e->getTrace());
            }

            $flush = true;
        }

        if ($flush) {
            $this->getEntityManager()->flush();
        }

        $output->write($this->normalize($contact));
    }

    public function normalize(Entity\Contact $contact): ?array
    {
        $normalized = [
            'id' => $contact->getId(),
            'first_name' => $contact->getFirstName(),
            'last_name' => $contact->getLastName(),
            'middle_name' => $contact->getMiddleName(),
            'contact_name' => $contact->getFullName(),
            'full_name' => $contact->getFullName(),
            'address' => $contact->getAddress(),
            'notes' => $contact->getNotes(),
            'last_call_at' => $contact->getLastCallAt()?->format(DateTimeInterface::ATOM),
            'created_at' => $contact->getCreatedAt()?->format(DateTimeInterface::ATOM),
            'tz' => $contact->getTimezone()?->getName(),
            'is_open' => $contact->isIsOpen(),
        ];

        // Местоположение контакта
        $normalized['location'] = [
            'city' => $contact->getCity() ?? '—',
            'region' => $contact->getRegion() ?? '—',
        ];

        // Канал
        $normalized['messenger_available'] = false;
        $normalized['messenger'] = null;

        try {
            $channel = $this->getRepository(Entity\ContactMessenger::class)->findOneBy([
                'contact' => $contact,
            ]);
            if (!is_null($channel)) {
                $normalized['messenger_available'] = true;
                $normalized['messenger'] = [
                    'id' => $channel->getMessenger()->getId(),
                    'string_id' => $channel->getMessenger()->getStringID(),
                    'name' => $channel->getMessenger()->getName(),
                ];
            }
        } catch (Throwable $exception) {
            $this->getLogger()->critical($exception->getMessage(), $exception->getTrace());
        }

        // Ответственный
        $normalized['owner'] = null;
        if ($contact->getOwner() instanceof Entity\User) {
            $normalized['owner'] = [
                'id' => $contact->getOwner()->getId(),
                'first_name' => $contact->getOwner()->getFirstName(),
                'last_name' => $contact->getOwner()->getLastName(),
                'full_name' => $contact->getOwner()->getFullName(),
            ];
        }

        // Теги
        $normalized['tags'] = $contact->getTags()->map(function (Entity\ContactTag $tag) {
            return [
                'id' => $tag->getId(),
                'name' => $tag->getName(),
                'color' => $tag->getColor(),
            ];
        })->toArray();

        // Проект
        $normalized['project'] = null;
        if ($contact->getProject() instanceof Entity\Project) {
            $normalized['project'] = [
                'id' => $contact->getProject()->getId(),
                'name' => $contact->getProject()->getName(),
            ];

            $normalized['project']['scenario'] = $contact->getProject()->getScenario();

            $normalized['project']['statuses'] = $contact->getProject()
                ->getStatuses()
                ->map(function (Entity\StatusGroup $statusGroup) {
                    return [
                        'id' => $statusGroup->getId(),
                        'name' => $statusGroup->getName(),
                        'color' => $statusGroup->getColor(),
                        'children' => $statusGroup->getStatuses()->map(function (Entity\Status $status) {
                            return [
                                'id' => $status->getId(),
                                'name' => $status->getName(),
                                'color' => $status->getGroup()->getColor(),
                            ];
                        })->toArray(),
                    ];
                })->toArray();
        }

        // Контактные данные
        $normalized['contact_details'] = $contact->getContactDetails()
            ->matching(Criteria::create()
                ->orderBy([
                    'type' => 'ASC',
                ]))
            ->map(function (Entity\ContactDetails $element) {
                return [
                    'id' => $element->getId(),
                    'value' => $element->getValue(),
                    'type' => $element->getType(),
                    'label' => $element->getLabel(),
                ];
            })->toArray();

        // Номер по умолчанию
        $normalized['contact_details_default'] = null;
        if (!is_null($contact->getContactDetailsDefault())) {
            $normalized['contact_details_default'] = [
                'id' => $contact->getContactDetailsDefault()->getId(),
                'value' => $contact->getContactDetailsDefault()->getValue(),
                'type' => $contact->getContactDetailsDefault()->getType(),
                'label' => $contact->getContactDetailsDefault()->getLabel(),
            ];
        }

        // Последний установленный статус
        $normalized['last_status'] = null;
        if ($contact->getLastStatus() instanceof Entity\Status) {
            $normalized['last_status'] = $contact->getLastStatus();
        }

        // можно звонить
        $normalized['allow_call'] = false;

        if ($normalized['project']) {
            $normalized['allow_call'] = true;
        }

        return $normalized;
    }
}
