<?php

namespace App\Component\CommandBus\Command\Contact;

use App\Entity as Entity;
use Doctrine\Common\Collections\Criteria;

trait ContactNormalizer
{
    /**
     *
     * @param Entity\Contact $contact
     *
     * @return array|null
     */
    public function normalize(Entity\Contact $contact): ?array
    {
        $normalized = [
            "id" => $contact->getId(),
            "first_name" => $contact->getFirstName(),
            "last_name" => $contact->getLastName(),
            "middle_name" => $contact->getMiddleName(),
            "contact_name" => $contact->getFullName(),
            "full_name" => $contact->getFullName(),
            "address" => $contact->getAddress(),
            "notes" => $contact->getNotes(),
            "last_call_at" => $contact->getLastCallAt(),
            "created_at" => $contact->getCreatedAt(),
            "tz" => $contact->getTimezone()?->getName(),
            "is_open" => $contact->isIsOpen()
        ];

        // Местоположение контакта
        $normalized["location"] = [
            "city" => $contact->getCity() ?? "—",
            "region" => $contact->getRegion() ?? "—"
        ];

        // Канал
        $normalized["messenger_available"] = false;
        $normalized["messenger"] = null;
        $channel = $this->getRepository(Entity\ContactMessenger::class)->findOneBy([
            "contact" => $contact
        ]);
        if (!is_null($channel)) {
            $normalized["messenger_available"] = true;
            $normalized["messenger"] = [
                "id" => $channel->getMessenger()->getId(),
                "string_id" => $channel->getMessenger()->getStringID(),
                "name" => $channel->getMessenger()->getName()
            ];
        }

        // Ответственный
        $normalized["owner"] = null;
        if ($contact->getOwner() instanceof Entity\User) {
            $normalized["owner"] = [
                "id" => $contact->getOwner()->getId(),
                "first_name" => $contact->getOwner()->getFirstName(),
                "last_name" => $contact->getOwner()->getLastName(),
                "full_name" => $contact->getOwner()->getFullName(),
            ];
        }

        // Теги
        $normalized["tags"] = $contact->getTags()->map(function (Entity\ContactTag $tag) {
            return [
                "id" => $tag->getId(),
                "name" => $tag->getName(),
                "color" => $tag->getColor()
            ];
        });

        // Проект
        $normalized["project"] = null;
        if ($contact->getProject() instanceof Entity\Project) {
            $normalized["project"] = [
                "id" => $contact->getProject()->getId(),
                "name" => $contact->getProject()->getName()
            ];

            $normalized["project"]["scenario"] = $contact->getProject()->getScenario();
            $normalized["project"]["statuses"] = $contact->getProject()
                ->getStatuses()
                ->map(function (Entity\StatusGroup $sg) {
                    return [
                        "id" => $sg->getId(),
                        "name" => $sg->getName(),
                        "color" => $sg->getColor(),
                        "children" => $sg->getStatuses()
                            ->map(function (Entity\Status $s) {
                                return [
                                    "id" => $s->getId(),
                                    "name" => $s->getName(),
                                ];
                            }),
                    ];
                });
        }

        // Контактные данные
        $normalized["contact_details"] = $contact->getContactDetails()
            ->matching(Criteria::create()
                ->orderBy([
                    "type" => "ASC"
                ]))
            ->map(function (Entity\ContactDetails $element) {
                return [
                    "id" => $element->getId(),
                    "value" => $element->getValue(),
                    "type" => $element->getType(),
                    "label" => $element->getLabel()
                ];
            });

        // Номер по умолчанию
        $normalized["contact_details_default"] = null;
        if (!is_null($contact->getContactDetailsDefault())) {
            $normalized["contact_details_default"] = [
                "id" => $contact->getContactDetailsDefault()->getId(),
                "value" => $contact->getContactDetailsDefault()->getValue(),
                "type" => $contact->getContactDetailsDefault()->getType(),
                "label" => $contact->getContactDetailsDefault()->getLabel()
            ];
        }

        // Последний установленный статус
        $normalized["last_status"] = null;
        if ($contact->getLastStatus() instanceof Entity\Status) {
            $normalized["last_status"] = $contact->getLastStatus();
        }

        // можно звонить
        $normalized["allow_call"] = false;

        if ($normalized["project"]) {
            $normalized["allow_call"] = true;
        }

        return $normalized;
    }
}