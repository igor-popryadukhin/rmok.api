<?php

namespace App\Component\CommandBus\Command\Project;

use App\Component\CommandBus;
use App\Entity;
use App\Exception\Http\NotFoundException;
use Doctrine\Common\Collections\Criteria;
use Exception;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\ConstraintViolationListInterface;

/**
 * Возвращает список участников проекта.
 */
class ProjectGetMembers extends CommandBus\AbstractCommand implements CommandBus\CommandBusHandleInterface, CommandBus\CommandBusValidator
{
    public function validate(CommandBus\Input\InputInterface $input): ConstraintViolationListInterface
    {
        return $this->validator
            ->validate(
                $input->getParameters(),
                new Assert\Collection([
                    'project_id' => [
                        new Assert\NotBlank(),
                        new Assert\Positive(),
                    ],
                    'offset' => [
                        new Assert\PositiveOrZero(),
                    ],
                    'count' => [
                        new Assert\Optional([
                            new Assert\Positive(),
                        ]),
                    ],
                ])
            );
    }

    public function handle(CommandBus\Input\InputInterface $input, CommandBus\Output\OutputInterface $output)
    {
        $project = $this->getRepository(Entity\Project::class)
            ->find($input->getParameter('project_id'));

        if (!$project instanceof Entity\Project) {
            throw new NotFoundException('The project was not found.');
        }
        $criteria = Criteria::create();
        $criteria
            ->orderBy([
                'last_activity_at' => 'DESC',
            ]);

        $criteria->setFirstResult($input->getParameter('offset', 0));
        $criteria->setFirstResult($input->getParameter('count', 50));

        // Члены проекта.
        $members = $project
            ->getMembers()
            ->matching($criteria);

        $output->write([
            'meta' => [
                'count' => $members->count(),
            ],
            'data' => array_map(fn ($item) => $this->normalize($item), $members->toArray()),
        ]);
    }

    public function normalize(Entity\User $object): ?array
    {
        $normalized = [
            'id' => $object->getId(),
            'first_name' => $object->getFirstName(),
            'last_name' => $object->getLastName(),
            'middle_name' => $object->getMiddleName(),
            'full_name' => $object->getFullName(),
            'userpic' => $object->getUserpic(),
            'gender' => $object->getGender(),
            'abbreviation' => $object->getAbbreviation(),
            'login' => $object->getLogin(),
            'status' => $object->getStatus(),
            'online' => $object->isOnline(),
            'busy' => $object->isBusy(),
            'is_busy' => $object->isBusy(),
            'last_login' => $object->getLastLogin(true),
            'last_activity_at' => $object->getLastActivityAt(),
            'created_at' => $object->getCreatedAt(),
        ];

        // Проект
        $normalized['project'] = null;
        try {
            if ($object->getProject() instanceof Entity\Project) {
                $normalized['project'] = [
                    'id' => $object->getProject()->getId(),
                    'name' => $object->getProject()->getName(),
                    'description' => $object->getProject()->getDescription(),
                    'created_at' => $object->getProject()->getCreatedAt(),
                ];
            }
        } catch (Exception $exception) {
        }

        // Страна
        $normalized['country'] = null;
        if ($object->getCountry() instanceof Entity\Country) {
            $normalized['country'] = [
                'id' => $object->getCountry()->getId(),
                'name' => $object->getCountry()->getName(),
                'full_name' => $object->getCountry()->getFullName(),
                'code' => $object->getCountry()->getCode(),
            ];
        }

//        if ($object->getPbxConfig() instanceof Entity\UserPBXConfig and $object->getPbxConfig()->getRtcConfiguration()) {
//            $normalized['pbx_configuration']['rtc_configuration'] = $object->getPbxConfig()->getRtcConfiguration();
//        } else {
//            // RTC Параметры по умолчанию.
//            $normalized['pbx_configuration']['rtc_configuration'] = [
//                'bundle_policy' => 'balanced',
//                'certificates' => [],
//                'ice_candidate_pool_size' => 0,
//                'ice_servers' => [],
//                'ice_transport_policy' => 'all',
//                'rtcp_mux_policy' => 'require',
//                'candidate_ready_timeout' => 0,
//            ];
//        }

        return $normalized;
    }
}
