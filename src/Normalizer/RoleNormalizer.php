<?php


namespace Src\Normalizer;


use Src\Entity\UserRole;
use Src\Security\Voter\VoterInterface;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;
use Symfony\Component\Serializer\Normalizer\CacheableSupportsMethodInterface;
use Symfony\Component\Serializer\Normalizer\ContextAwareNormalizerInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Class RoleNormalizer
 *
 * @package Src\Normalizer
 */
class RoleNormalizer implements ContextAwareNormalizerInterface, CacheableSupportsMethodInterface
{
    private ParameterBagInterface $params;
    private TranslatorInterface $translator;

    /**
     * RoleNormalizer constructor.
     *
     * @param ParameterBagInterface $params
     * @param TranslatorInterface   $translator
     */
    public function __construct(ParameterBagInterface $params, TranslatorInterface $translator)
    {
        $this->params = $params;
        $this->translator = $translator;
    }

    /**
     * @param UserRole    $object
     * @param string|null $format
     * @param array       $context
     *
     * @return array
     */
    public function normalize($object, string $format = null, array $context = []): array
    {
        $normalized = [
            "id" => $object->getId(),
            "name" => $object->getName(),
            "use" => $object->getUse(),
        ];

        if (in_array("permissions", $context)) {
            $normalized["permissions"] = $object->getPermissions()->map(function ($permission) {
                return $permission->getName();
            });

            $permissions = [];
            foreach ($this->params->get("app.voters") as $item) {
                /** @var VoterInterface $item */

                $attributes = [];
                foreach ($item::getPermissions() as $permission) {
                    $attributes[] = [
                        "title" => $this->translator->trans($permission),
                        "name" => $permission,
                        "granted" => $normalized['permissions']->contains($permission)
                    ];
                }

                /** @var $item VoterInterface */
                $permissions[] = [
                    "title" => $this->translator->trans($item::getName()),
                    "permissions" => $attributes
                ];
            }

            $normalized['permissions'] = $permissions;
        }

        return $normalized;
    }

    public function supportsNormalization($data, string $format = null, array $context = []): bool
    {
        return $data instanceof UserRole;
    }

    public function hasCacheableSupportsMethod(): bool
    {
        return true;
    }
}