<?php

namespace Src\Component\CommandBus\Command\Contact;

use Doctrine\ORM\Tools\Pagination\Paginator;
use Exception;
use libphonenumber\PhoneNumberUtil;
use Src\Component\CommandBus\AbstractCommand;
use Src\Component\CommandBus\CommandBusBeforeHandle;
use Src\Component\CommandBus\CommandBusHandleInterface;
use Src\Component\CommandBus\CommandBusValidator;
use Src\Component\CommandBus\Input\InputInterface;
use Src\Entity as Entity;
use Src\Exception\Http\ForbiddenException;
use Src\Repository\ContactRepository;
use Symfony\Component\Serializer\Exception\ExceptionInterface;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\ConstraintViolationListInterface;

/**
 * Возвращает список новых контактов.
 *
 * @class ContactsGetListOfNew
 */
class ContactsGetListOfNew extends AbstractCommand implements CommandBusHandleInterface, CommandBusValidator, CommandBusBeforeHandle
{
    /**
     * @param InputInterface $input
     *
     * @return void
     * @throws ForbiddenException
     */
    public function beforeHandle(InputInterface $input)
    {
        if (!$this->getUser()->getProject() instanceof Entity\Project) {
            throw new ForbiddenException(
                "Для получения списка, требуется установить проект.",
                "require_set_project"
            );
        }
    }

    /**
     * @param InputInterface $input
     *
     * @return mixed
     * @throws ExceptionInterface
     */
    public function handle(InputInterface $input)
    {
        /** @var ContactRepository $contactRepository */
        $contactRepository = $this->getRepository(Entity\Contact::class);

        // Разрази меня гром, напишу запрос непосредственно в контроллере, так как это больше негде не используется
        // Почему я это делаю?

        $qb = $contactRepository->createQueryBuilder("c");

        // И только текущего пользователя
        $qb = $qb
            ->andWhere("c.owner = :user_id")
            ->setParameter("user_id", $this->getUser()->getId());

        // И только текущего проекта
        $qb = $qb
            ->andWhere("c.project = :project_id")
            ->setParameter("project_id", $this->getUser()->getProject()->getId());

        // И не показываем использованные (то есть мы уже им позвонили)
        $qb = $qb
            ->andWhere("SIZE(c.history) = 0");

        $qb = $qb->select("c");
        $qb = $qb->orderBy("c.id", "ASC");

        $qb = $qb->setFirstResult($input->getParameter("offset", 0));
        $qb = $qb->setMaxResults($input->getParameter("count", 100));

        $contacts = new Paginator($qb->getQuery());

        $contactsNormalized = $this->normalizer->normalize($contacts->getQuery()->getResult(), null, []);

        return $this->json([
            "meta" => [
                "type" => "array",
                "count" => $contacts->count()
            ],
            "data" => $contactsNormalized
        ]);
    }

    /**
     * Здесь опиши всё, что необходимо проверить до того как данные будут переданы в исполнитель
     *
     * @param InputInterface $input
     *
     * @return ConstraintViolationListInterface
     */
    public function validate(InputInterface $input)
    {
        return $this->validator
            ->validate(
                $input->getParameters(),
                new Assert\Collection([
                    "fields" => [
                        "offset" => [
                            new Assert\Optional([
                                new Assert\PositiveOrZero(),
                            ])
                        ],
                        "count" => [
                            new Assert\Optional([
                                new Assert\Positive(),
                            ])
                        ]
                    ]
                ])
            );
    }

    /**
     *
     */
    public function finallyHandle ()
    {
        // Метод будет вызван после выполнения handle функции
    }
}