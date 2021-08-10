<?php

namespace Src\Component\CommandBus\Command\Contact;

use DateTime;
use Doctrine\Common\Collections\ArrayCollection;
use Exception;
use Src\Classes\Functions;
use Src\Classes\Helper;
use Src\Component\CommandBus\AbstractCommand;
use Src\Component\CommandBus\CommandBusBeforeHandle;
use Src\Component\CommandBus\CommandBusHandleInterface;
use Src\Component\CommandBus\CommandBusValidator;
use Src\Component\CommandBus\Input\InputInterface;
use Src\Entity as Entity;
use Src\Exception\Http\ConflictException;
use Src\Exception\Http\UnprocessableEntity;
use Src\Repository\ContactRepository;
use Src\Security\Voter\ContactVoter;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Validator\Constraints as Assert;

/**
 *
 */
class ContactTransfer extends AbstractCommand implements CommandBusHandleInterface, CommandBusValidator, CommandBusBeforeHandle
{

    /**
     * @param InputInterface $input
     *
     * @return void
     * @throws ConflictException
     * @throws Exception
     */
    public function beforeHandle(InputInterface $input)
    {
        if ($input->hasParameter("contact_created_at")) {
            $input->setParameter("contact_created_at", Helper::unixtimeToDatePeriod($input->getParameter("contact_created_at")));
        }

        if ($input->hasParameter("tag_ids")) {
            $input->setParameter("tag_ids", Functions::explode(",", $input->getParameter("tag_ids"), PHP_INT_MAX, ["trim", "intval"]));
        }

        if ($input->hasParameter("status_ids")) {
            $input->setParameter("status_ids", Functions::explode(",", $input->getParameter("status_ids"), PHP_INT_MAX, ["trim", "intval"]));
        }

        if (!$this->isGranted(ContactVoter::VIEW_OUTSIDE_PROJECT)) {
            $project = $this->getUser()->getProject();

            if (!$project instanceof Entity\Project) {
                throw new ConflictException("Проект не установлен");
            }

            $input->setParameter("project_ids", [$project->getId()]);
        }
    }

    /**
     * @param InputInterface $input
     *
     * @return JsonResponse
     * @throws ConflictException
     * @throws UnprocessableEntity
     */
    public function handle(InputInterface $input): JsonResponse
    {
        /** @var ContactRepository $contactRepository */
        $contactRepository = $this->getRepository(Entity\Contact::class);
        $projectRepository = $this->getRepository(Entity\Project::class);

        $target_users = new ArrayCollection($contactRepository->findBy(["id" => $input->getParameter("target_users")]));

        if ($target_users->count() == 0) {
            throw new ConflictException("The target users are not available.", "users_unavailable");
        }


        $target_contacts = new ArrayCollection($contactRepository->findBy([
            "id" => $input->getParameter("target_contacts", [])
        ]));

        if ($target_contacts->count() == 0) {
            throw new ConflictException("The target contacts are not available.", "contacts_unavailable");
        }

        $project = null;
        if ($input->hasParameter("target_project")) {
            $project = $projectRepository->find($input->getParameter("target_project", 0));
            if (!$project instanceof Entity\Project) {
                throw new ConflictException("Project unavailable", "project_unavailable");
            }
        }

        $new_date_time = null;
        if ($input->hasParameter("new_date")) {
            $new_date_time = new DateTime();
            $new_date_time->setTimestamp($input->getParameter("new_date"));
        }

        /**
         * Итератор пользователей (получателей контактов)
         */
        $target_user_iterator = $target_users->getIterator();

        if($target_users->count() > $target_contacts->count()) {
            throw new UnprocessableEntity("Logical parameters count error", "logical_parameters_count_error");
        }


        /**
         * В цикле реализован механизм передачи контактов следующему пользователю.
         *
         * @var Entity\Contact $target_contact
         */
        foreach ($target_contacts as $target_contact) {

            if (!$target_user_iterator->current() instanceof Entity\User) {
                // Перехожу в начало массива
                $target_user_iterator->rewind();
            }

            /**@var Entity\User $targetUser */
            $targetUser = $target_user_iterator->current();

            // Устанавливаю нового владельца контакта.
            $target_contact->setOwner($targetUser);

            // Опционально меняем проект контакта.
            if ($project instanceof Entity\Project) {
                $target_contact->setProject($project);
                $target_contact->setLastCallAt(null);
            } else {
                // Передача истории

                $target_contact->getHistory()->forAll(function ($key, $entity) use ($targetUser) {
                    /** @var Entity\ContactHistory $entity */
                    $entity->setOwner($targetUser);

                    return true;
                });

                // Механизм передачи задач закреплённых за контактом
                $target_contact->getTasks()->forAll(function ($key, $task) use ($target_contact, $target_user_iterator) {

                    /** @var Entity\Task $task */
                    $task->setPerformer($target_user_iterator->current()); // Устанавливаю нового исполнителя.
                    $task->setContact($target_contact);
                    $task->setProject($target_contact->getProject()); // Текущий проект контакта передаём задаче.

                    return true;
                });
            }

            // Если требуется установить новую дату создания контакта
            if ($new_date_time instanceof DateTime) {
                $target_contact->setCreatedAt($new_date_time);
            }

            $target_user_iterator->next();
        }

        // Очистить слушателей ContactHistory при передаче истории.
        $metadata = $this->getEntityManager()->getMetadataFactory()->getMetadataFor(Entity\ContactHistory::class);
        foreach ($metadata->entityListeners as $event => $listeners) {
            foreach ($listeners as $key => $listener) {
                unset($listeners[$key]);
            }
            $metadata->entityListeners[$event] = $listeners;
        }

        $this->getEntityManager()->flush();

        return $this->json([
            "count" => $target_contacts->count() // Количество переданных контактов
        ]);

    }

    /**
     * Здесь опиши всё, что необходимо проверить до того как данные будут переданы в исполнитель
     *
     * @param InputInterface $input
     *
     * @return mixed
     */
    public function validate(InputInterface $input)
    {
        return $this->validator
            ->validate(
                $input->getParameters(),
                new Assert\Collection([
                    "fields" => [
                        "owner_id" => [
                            new Assert\Optional([
                                new Assert\Type(["string"])
                            ])
                        ],
                        "project_id" => [
                            new Assert\Optional([
                                new Assert\Type(["string"])
                            ])
                        ],
                        "group_id" => [
                            new Assert\Optional([
                                new Assert\Positive()
                            ])
                        ]
                    ]
                ])
            );
    }
}