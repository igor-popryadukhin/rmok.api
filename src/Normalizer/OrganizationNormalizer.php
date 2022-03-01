<?php


namespace App\Normalizer;

use App\Entity\Organization;
use App\Entity\User;
use Exception;
use Symfony\Component\Serializer\Normalizer\CacheableSupportsMethodInterface;
use Symfony\Component\Serializer\Normalizer\ContextAwareNormalizerInterface;

/**
 * Class OrganizationNormalizer
 *
 * @package App\Normalizer
 */
class OrganizationNormalizer implements ContextAwareNormalizerInterface, CacheableSupportsMethodInterface
{

    /**
     *  Контекст
     */
    private array $context;

    /**
     * @param Organization $object
     * @param string|null  $format
     * @param array        $context
     *
     * @return array|null
     */
    public function normalize($object, string $format = null, array $context = []): ?array
    {
        $this->context = $context;

        $normalized = [];

        $normalized["id"] = $object->getId();
        $normalized["name"] = $object->getName();
        $normalized["sphere_activity"] = $object->getSphereActivity();
        $normalized["inn"] = $object->getInn();
        $normalized["cpp"] = $object->getCpp();

        if ($this->hasContextOption("site")) {
            $normalized["site"] = $object->getSite();
        }

        if ($this->hasContextOption("tags")) {
            $normalized["tags"] = $object->getTags();
        }

        if ($this->hasContextOption("responsible.full")) {
            try {
                $responsible = $object->getResponsible();
                $normalized["responsible"] = null;
                if ($responsible instanceof User) {
                    $normalized["responsible"]["id"] = $responsible->getId();
                    $normalized["responsible"]["first_name"] = $responsible->getFirstName();
                    $normalized["responsible"]["last_name"] = $responsible->getLastName();
                    $normalized["responsible"]["middle_name"] = $responsible->getMiddleName();
                    $normalized["responsible"]["userpic"] = $responsible->getUserpic();
                    $normalized["responsible"]["login"] = $responsible->getLogin();
                    $normalized["responsible"]["email"] = $responsible->getEmail();
                    $normalized["responsible"]["phone"] = $responsible->getPhone();
                    // $normalized["responsible"]["is_super_admin"]= $responsible->isSuperAdmin(); // Не кому не нужно знать, что есть такое свойство
                    $normalized["responsible"]["status"] = $responsible->getStatus();
                    $normalized["responsible"]["contacts_count"] = $responsible->getContactsCount();
                    $normalized["responsible"]["created_at"] = $responsible->getCreatedAt(true);
                }
            } catch (Exception $exception) {
                $normalized["responsible"] = null;
            }
        } else if ($this->hasContextOption("responsible.short")) {
            try {
                $responsible = $object->getResponsible();
                $normalized["responsible"] = null;
                if ($responsible instanceof User) {
                    $normalized["responsible"]["id"] = $responsible->getId();
                    $normalized["responsible"]["first_name"] = $responsible->getFirstName();
                    $normalized["responsible"]["last_name"] = $responsible->getLastName();
                    $normalized["responsible"]["middle_name"] = $responsible->getMiddleName();
                }
            } catch (Exception $exception) {
                $normalized["responsible"] = null;
            }
        }

        $normalized["email"] = $object->getEmail();
        $normalized["phone"] = $object->getPhone();
        $normalized["city"] = $object->getCity();
        $normalized["address"] = $object->getAddress();
        $normalized["region"] = $object->getRegion();
        $normalized["description"] = $object->getDescription();

        $normalized["created_at"] = $object->getCreatedAt(true);

        return $normalized;
    }

    /**
     * Проверка опции/параметра в контексте
     * TODO: вынести с общий/базовый абстрактный нормализатор например AbstractNormalizer или BaseNormalizer
     *
     * @param string $name
     *
     * @return bool
     */
    private function hasContextOption(string $name): bool
    {
        return in_array($name, $this->context) || array_key_exists($name, $this->context);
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
        return $data instanceof Organization;
    }

    /**
     * @return bool
     */
    public function hasCacheableSupportsMethod(): bool
    {
        return true;
    }

}
