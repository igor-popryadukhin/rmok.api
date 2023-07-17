<?php

namespace App\Normalizer;

use App\Entity\ProjectIntegrationSettings;
use App\Entity\User;
use Exception;
use Psr\Log\LoggerInterface;
use Symfony\Component\Security\Core\Security;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;
use Symfony\Component\Serializer\Normalizer\ObjectNormalizer;

/**
 * Class ContactNormalizer.
 */
class ProjectIntegrationSettingsNormalizer implements NormalizerInterface
{
    use TraitNormalizer;

    private ?User $user;
    private Security $security;
    private LoggerInterface $logger;
    private ObjectNormalizer $normalizer;

    /**
     * ProjectNormalizer constructor.
     */
    public function __construct(Security $security, LoggerInterface $logger, ObjectNormalizer $normalizer)
    {
        $this->security = $security;
        $this->user = $security->getUser();
        $this->logger = $logger;
        $this->normalizer = $normalizer;
    }

    /**
     * @param ProjectIntegrationSettings $object
     *
     * @throws Exception
     */
    public function normalize($object, string $format = null, array $context = []): ?array
    {
        $normalized = [
            'id' => $object->getId(),
            'name' => $object->getName(),
            'main_project' => ['id' => $object->getMainProject()->getId()],
            'half_project' => ['id' => $object->getHalfProject()->getId()],
            'cross_project' => ['id' => $object->getCrossProject()->getId()],
            'half_cross_project' => ['id' => $object->getHalfCrossProject()->getId()],
            'half_cross_tag' => $object->getHalfCrossTag(),
            'half_tag' => $object->getHalfTag(),
            'cross_tag' => $object->getCrossTag(),
            'main_tag' => $object->getMainTag(),
            'external_project_id' => $object->getExternalProjectId(),
        ];

        return $normalized;
    }

    /**
     * @param mixed $data
     */
    public function supportsNormalization($data, string $format = null, array $context = []): bool
    {
        return $data instanceof Contact;
    }
}
