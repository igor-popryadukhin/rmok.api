<?php

namespace App\Component\CommandBus\Command\User;
use App\Classes\Functions;
use App\Component\CommandBus\AbstractCommand;
use App\Component\CommandBus\CommandBusBeforeHandle;
use App\Component\CommandBus\CommandBusHandleInterface;
use App\Component\CommandBus\CommandBusValidator;
use App\Component\CommandBus\Input\InputInterface;
use App\Component\CommandBus\Output\OutputInterface;
use App\DTO\ParamsGetUsers;
use App\Entity as Entity;
use App\Repository\UserRepository;
use Symfony\Component\Validator\Constraints as Assert;

/**
 *
 *
 * UserCreate
 */
class UserGet extends AbstractCommand implements CommandBusHandleInterface, CommandBusBeforeHandle, CommandBusValidator
{
    /**
     * @param InputInterface $input
     *
     * @return void
     */
    public function beforeHandle(InputInterface $input)
    {
        if ($input->hasParameter("fields")) {
            $input->setParameter("fields", Functions::explode(",", $input->getParameter("fields"), 1000, ["trim"]));
        }
    }

    /**
     * @param \App\Component\CommandBus\Input\InputInterface   $input
     * @param \App\Component\CommandBus\Output\OutputInterface $output
     *
     * @return void
     */
    public function handle(InputInterface $input, OutputInterface $output)
    {
        /** @var UserRepository $userRepository */
        $userRepository = $this->getRepository(Entity\User::class);

        if ($input->hasParameter("target_users")) {
            // Если хотим загрузить только выбранных пользователей
            $usersResult = $userRepository->findUsersByIds($input->getParameter("target_users"));
        } else {

            $usersResult = $userRepository
                ->getUsers(
                    q: $input->getParameter("q", null),
                    project_id: $input->getParameter("project_id", 0),
                    user_group_id: $input->getParameter("user_group_id", 0)
                );
        }

        $usersResult->getQuery()->setFirstResult($input->getParameter("offset", 0));
        $usersResult->getQuery()->setMaxResults($input->getParameter("count", 100));

        $output->write($usersResult);
    }


    /**
     * @param InputInterface $input
     *
     * @throws \App\Exception\Http\BadRequestException
     */
    public function validate(InputInterface $input)
    {
        $violations = $this->validator
            ->validate(
                $input->getParameters(),
                new Assert\Collection([
                    "fields" => [
                        "q" => [
                            new Assert\Optional([
                                new Assert\Type("string"),
                            ])
                        ],
                        "project_id" => [
                            new Assert\Optional([
                                new Assert\Positive(),
                            ])
                        ],
                        "user_group_id" => [
                            new Assert\Optional([
                                new Assert\Positive(),
                            ])
                        ],
                        "offset" => [
                            new Assert\Optional([
                                new Assert\Type(["string"])
                            ])
                        ],
                        "count" => [
                            new Assert\Optional([
                                new Assert\Type(["string"])
                            ])
                        ],
                    ]
                ])
            );

        if (count($violations) > 0) {
            $this->throwBadRequest($violations);
        }
    }
}