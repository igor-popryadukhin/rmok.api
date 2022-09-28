<?php

namespace App\Component\CommandBus\Command\Contact;

use App\Component\CommandBus;
use App\Entity;
use App\Exception\Http\ForbiddenException;
use App\Repository\ContactRepository;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\ConstraintViolationListInterface;

/**
 * Возвращает список новых контактов.
 *
 * @class ContactsGetListOfNew
 */
class ContactsGetListOfNew extends CommandBus\AbstractCommand implements CommandBus\CommandBusHandleInterface, CommandBus\CommandBusValidator, CommandBus\CommandBusBeforeHandle
{
    /**
     * @param InputInterface $input
     *
     * @throws ForbiddenException
     */
    public function beforeHandle(CommandBus\Input\InputInterface $input): void
    {
        if (!$this->getUser()->getProject() instanceof Entity\Project) {
            throw new ForbiddenException('Для получения списка, требуется установить проект.', 'require_set_project');
        }
    }

    public function handle(CommandBus\Input\InputInterface $input, CommandBus\Output\OutputInterface $output)
    {
        /** @var ContactRepository $contactRepository */
        $contactRepository = $this->getRepository(Entity\Contact::class);

        // Разрази меня гром, напишу запрос непосредственно в контроллере, так как это больше негде не используется
        // Почему я это делаю?

        $qb = $contactRepository->createQueryBuilder('c');

        // И только текущего пользователя
        $qb = $qb
            ->andWhere('c.owner = :user_id')
            ->setParameter('user_id', $this->getUser()->getId());

        // И только текущего проекта
        $qb = $qb
            ->andWhere('c.project = :project_id')
            ->setParameter('project_id', $this->getUser()->getProject()->getId());

        // И не показываем использованные (то есть мы уже им позвонили)
        $qb = $qb
            ->andWhere('SIZE(c.history) = 0');

        $qb = $qb->select('c');
        $qb = $qb->orderBy('c.id', 'ASC');

        $qb = $qb->setFirstResult($input->getParameter('offset', 0));
        $qb = $qb->setMaxResults($input->getParameter('count', 50));

        $paginator = new Paginator($qb->getQuery());

        $output->write([
            'meta' => [
                'count' => $paginator->count(),
            ],
            'data' => $this->normalizer->normalize($paginator->getQuery()->getResult()),
        ]);
    }

    public function validate(CommandBus\Input\InputInterface $input): ConstraintViolationListInterface
    {
        return $this->validator
            ->validate(
                $input->getParameters(),
                new Assert\Collection([
                    'fields' => [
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
}
