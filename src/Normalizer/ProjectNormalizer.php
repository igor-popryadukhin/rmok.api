<?php

namespace App\Normalizer;

use App\Entity\Organization;
use App\Entity\Project;
use App\Entity\Status;
use App\Entity\StatusGroup;
use App\Entity\User;
use ArrayObject;
use Doctrine\ORM\PersistentCollection;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;
use Symfony\Component\Serializer\Normalizer\ObjectNormalizer;

/**
 * Class ProjectNormalizer.
 */
class ProjectNormalizer implements NormalizerInterface
{
    private ObjectNormalizer $normalizer;

    /**
     * ProjectNormalizer constructor.
     */
    public function __construct(ObjectNormalizer $normalizer)
    {
        $this->normalizer = $normalizer;
    }

    public function normalize($object, string $format = null, array $context = []): float|int|bool|ArrayObject|array|string|null
    {
        $normalized = [
            'id' => $object->getId(),
            'name' => $object->getName(),
            'description' => $object->getDescription(),
            'queue_number' => $object->getQueueNumber(),
            'created_at' => $object->getCreatedAt(),
        ];

        if (in_array('scenario', $context)) {
            $normalized['scenario'] = $object->getScenario();
        }

        if (in_array('members', $context)) {
            if ($object->getMembers() instanceof PersistentCollection) {
                $normalized['members'] = $object->getMembers()->map(function (User $member) {
                    return [
                        'id' => $member->getId(),
                        'first_name' => $member->getFirstName(),
                        'last_name' => $member->getLastName(),
                        'middle_name' => $member->getMiddleName(),
                        'userpic' => $member->getUserpic(),
                    ];
                });
            }
        }

        if (in_array('organization', $context)) {
            if ($object->getOrganization() instanceof Organization) {
                $normalized['organization'] = [
                    'id' => $object->getOrganization()->getId(),
                    'name' => $object->getOrganization()->getName(),
                    'description' => $object->getOrganization()->getDescription(),
                    'phone' => $object->getOrganization()->getPhone(),
                    'email' => $object->getOrganization()->getEmail(),
                    'region' => $object->getOrganization()->getRegion(),
                    'city' => $object->getOrganization()->getCity(),
                    'address' => $object->getOrganization()->getAddress(),
                    'cpp' => $object->getOrganization()->getCpp(),
                    'inn' => $object->getOrganization()->getInn(),
                    'created_at' => $object->getOrganization()->getCreatedAt(true),
                ];
            }
        }

        if (in_array('statuses', $context) or array_key_exists('statuses', $context)) {
            if ($object->getStatuses() instanceof PersistentCollection) {
                $normalized['statuses'] = $object->getStatuses()->map(function (StatusGroup $statusGroup) use ($context) {
                    $status = [
                        'id' => $statusGroup->getId(),
                        'name' => $statusGroup->getName(),
                        'color' => $statusGroup->getColor(),
                    ];

                    // Дополнительно включает children
                    if (in_array('children', $context['statuses'] ?? [])) {
                        $status['children'] = $statusGroup->getStatuses()->map(function (Status $status) {
                            return [
                                'id' => $status->getId(),
                                'name' => $status->getName(),
                                'actions' => $status->getActions(),
                            ];
                        });
                    }

                    return $status;
                });
            }
        }

        return $normalized;
    }

    public function supportsNormalization($data, string $format = null, array $context = []): bool
    {
        return $data instanceof Project;
    }
}
