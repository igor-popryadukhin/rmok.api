<?php

namespace App\Component\CommandBus\Command\User;
use App\Component\CommandBus\AbstractCommand;
use App\Component\CommandBus\CommandBusBeforeHandle;
use App\Component\CommandBus\CommandBusHandleInterface;
use App\Component\CommandBus\CommandBusValidator;
use App\Component\CommandBus\Input\InputInterface;
use App\Component\CommandBus\Output\OutputInterface;
use App\Entity as Entity;
use App\Repository\UserRepository;
use DateTimeInterface;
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

    /**
     * @param InputInterface $input
     *
     * @return void
     */
    public function beforeHandle(InputInterface $input): void
    {
        // TODO: Handle before
    }

    /**
     * @param \App\Component\CommandBus\Input\InputInterface   $input
     * @param \App\Component\CommandBus\Output\OutputInterface $output
     *
     * @return void
     */
    public function handle(InputInterface $input, OutputInterface $output): void
    {
        /** @var UserRepository $userRepository */
        $userRepository = $this->getRepository(Entity\User::class);

        $paginator = $userRepository
            ->fetch(
                q: $input->getParameter("q", null),
                project_id: $input->getParameter("project_id", 0),
                offset: $input->getParameter("offset", 0),
                count: $input->getParameter("count", 100)
            );

        $output->write([
            "meta" => [
                "count" => $paginator->count()
            ],
            "data" => array_map(fn($item) => $this->normalize($item), $paginator->getQuery()->getArrayResult())
        ]);
    }


    /**
     * @param array $item
     *
     * @return array
     */
    private function normalize(array $item): array
    {
        $normalized = [
            "id" => (integer)$item["id"],
            "uuid" => $item["uuid"],
            "first_name" => $item["first_name"],
            "last_name" => $item["last_name"],
            "middle_name" => $item["middle_name"],
            "login" => $item["login"],
            "last_activity_at" => $item["last_activity_at"]
        ];

        if ($item["last_activity_at"] instanceof DateTimeInterface) {
            $normalized["online"] = $item["last_activity_at"] > new \DateTime('1 minutes ago');
        }

        $normalized["project"] = null;
        if ($item["project_id"]) {
            $normalized["project"] = [
                "id" => (integer)$item["project_id"],
                "name" => $item["project_name"],
            ];
        }

        $normalized["abbreviation"] = join("", [
            mb_substr($item["last_name"], 0, 1),
            mb_substr($item["first_name"], 0, 1)
        ]);

        $normalized["full_name"] = join(" ", [
            $item["last_name"],
            $item["first_name"],
            $item["middle_name"],
        ]);


        return $normalized;
    }
}