<?php


namespace Src\Normalizer;


use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\ORM\PersistentCollection;
use Exception;
use Psr\Log\LoggerInterface;
use Src\Entity\ProjectIntegrationSettings;
use Src\Entity\Organization;
use Src\Entity\Project;
use Src\Entity\Status;
use Src\Entity\StatusGroup;
use Src\Entity\User;
use Symfony\Component\Security\Core\Security;
use Symfony\Component\Serializer\Normalizer\AbstractNormalizer;
use Symfony\Component\Serializer\Normalizer\ContextAwareNormalizerInterface;
use Symfony\Component\Serializer\Normalizer\ObjectNormalizer;
use function Aws\map;

/**
 * Class ContactNormalizer
 *
 * @package Src\Normalizer
 */
class ProjectIntegrationSettingsNormalizer implements ContextAwareNormalizerInterface
{
    use TraitNormalizer;

    private ?User $user;
    private Security $security;
    private LoggerInterface $logger;
    private ObjectNormalizer $normalizer;

    /**
     * ProjectNormalizer constructor.
     *
     * @param Security         $security
     * @param LoggerInterface  $logger
     * @param ObjectNormalizer $normalizer
     */
    public function __construct(Security $security, LoggerInterface $logger, ObjectNormalizer $normalizer)
    {
        $this->security = $security;
        $this->user = $security->getUser();
        $this->logger = $logger;
        $this->normalizer = $normalizer;
    }

    /**
     * @param ProjectIntegrationSettings     $object
     * @param string|null $format
     * @param array       $context
     *
     * @return array|null
     * @throws Exception
     */
    public function normalize($object, string $format = null, array $context = []): ?array
    {
        $normalized = [
            "id" => $object->getId(),
            "name" => $object->getName(),
            "main_project" => array('id'=>$object->getMainProject()->getId()),
            "half_project" => array('id'=>$object->getHalfProject()->getId()),
            "cross_project" => array('id'=>$object->getCrossProject()->getId()),
            "half_cross_project" => array('id'=>$object->getHalfCrossProject()->getId()),
            "half_cross_tag" => $object->getHalfCrossTag(),
            "half_tag" => $object->getHalfTag(),
            "cross_tag" => $object->getCrossTag(),
            "main_tag" => $object->getMainTag(),
            "external_project_id" => $object->getExternalProjectId(),
        ];


        return $normalized;
    }


    /**
     * @param mixed       $data
     * @param string|null $format
     * @param array       $context
     *
     * @return bool
     */
    public function supportsNormalization($data, string $format = null, array $context = []): bool
    {
        return $data instanceof Contact;
    }
}
