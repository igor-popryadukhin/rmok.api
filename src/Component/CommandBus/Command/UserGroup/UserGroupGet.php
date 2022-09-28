<?php

namespace App\Component\CommandBus\Command\UserGroup;

use App\Component\CommandBus;
use App\Entity;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\ConstraintViolationListInterface;

/**
 * Возвращает список групп пользователей.
 *
 * UserGroupGet
 */
class UserGroupGet extends CommandBus\AbstractCommand implements CommandBus\CommandBusHandleInterface, CommandBus\CommandBusValidator
{
    public function beforeHandle(CommandBus\Input\InputInterface $input)
    {
        if ($input->hasParameter('group_ids')) {
            $matches = preg_split("/[\s+,]+/s", $input->getParameter('group_ids'));
            if ($matches) {
                $input->setParameter('group_ids', array_map(function ($e) {
                    return (int) $e;
                }, $matches));
            }
        }
    }

    public function handle(CommandBus\Input\InputInterface $input, CommandBus\Output\OutputInterface $output): void
    {
        $userGroupRepository = $this->getRepository(Entity\UserGroup::class);

        if ($input->hasParameter('group_ids')) {
            $groups = $userGroupRepository->findBy(['id' => $input->getParameter('group_ids')]);
            $groupsCount = count($groups);
        } else {
            $result = $userGroupRepository->findGroups($input->getParameters());
            $groups = $result->getQuery()->getResult();
            $groupsCount = $result->count();
        }

        $groupsNormalized = $this->normalizer->normalize($groups);
        $output->write([
            'meta' => [
                'type' => 'array',
                'count' => $groupsCount,
            ],
            'data' => $groupsNormalized,
        ]);
    }

    public function validate(CommandBus\Input\InputInterface $input): ConstraintViolationListInterface
    {
        return $this->validator
            ->validate(
                $input->getParameters(),
                new Assert\Collection(
                    [
                        'q' => [
                            new Assert\Optional([
                                new Assert\Type('string'),
                            ]),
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
                        'group_ids' => [
                            new Assert\Optional([
                                new Assert\Regex(['pattern' => "/^[\d+,\s+]+$/"]),
                            ]),
                        ],
                    ]
                )
            );
    }
}
