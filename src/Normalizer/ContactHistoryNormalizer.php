<?php


namespace Src\Normalizer;

use DateTime;
use Exception;
use Src\Entity\Contact;
use Src\Entity\ContactHistory;
use Src\Entity\Status;
use Src\Entity\User;
use Symfony\Component\Serializer\Normalizer\CacheableSupportsMethodInterface;
use Symfony\Component\Serializer\Normalizer\ContextAwareNormalizerInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Class GroupNormalizer
 *
 * @package Src\Normalizer
 */
class ContactHistoryNormalizer implements ContextAwareNormalizerInterface, CacheableSupportsMethodInterface
{

    /**
     *  Контекст
     */
    private array $context;

    private TranslatorInterface $translator;

    /**
     * ContactHistoryNormalizer constructor.
     *
     * @param TranslatorInterface $translator
     */
    public function __construct(TranslatorInterface $translator)
    {
        $this->translator = $translator;
    }

    /**
     * @param ContactHistory $object
     * @param string|null    $format
     * @param array          $context
     *
     * @return array|null
     */
    public function normalize($object, string $format = null, array $context = []): ?array
    {
        $this->context = $context;

        $normalized = [
            "id" => $object->getId(),
            "direction" => $object->getDirection(),
            "status_result" => $object->getStatusResult(),
            "status_color" => $object->getStatusColor(),
            "comment" => $object->getComment(),
            "originator" => $object->getOriginator(),
            "cause" => $object->getCause(),
            "audio_recording_id" => $object->getAudioRecordingId(),
            "type" => $object->getType(),
            "target" => $object->getTarget(),

            "call_start_time" => $object->getCallStartTime(),
            "call_end_time" => $object->getCallEndTime(),
            "session_start_time" => $object->getSessionStartTime(),
            "session_end_time" => $object->getSessionEndTime(),
            "created_at" => $object->getCreatedAt()
        ];


        // Создатель исторической записи
        $normalized["creator"] = null;
        try {
            if ($object->getCreator() instanceof User) {
                $normalized["creator"]["id"] = $object->getCreator()->getId();
                $normalized["creator"]["first_name"] = $object->getCreator()->getFirstName();
                $normalized["creator"]["last_name"] = $object->getCreator()->getLastName();
                $normalized["creator"]["middle_name"] = $object->getCreator()->getMiddleName();
                $normalized["creator"]["is_deleted"] = $object->getCreator()->isDeletedAt();
            }
        } catch (Exception $exception) {
            $normalized["creator"] = null;
        }

        if ($this->hasContextOption("status")) {
            $status = $object->getStatus();

            $normalized["status"] = null;
            try {
                if ($status instanceof Status) {
                    $normalized["status"]["id"] = $status->getId();
                    $normalized["status"]["name"] = $status->getName();
                    $normalized["status"]["color"] = $status->getGroup()->getColor();
                }
            } catch (Exception $exception) {
                $normalized["status"] = null;
            }
        }

        if ($this->hasContextOption("contact")) {
            $contact = $object->getContact();

            $normalized["contact"] = null;
            if ($contact instanceof Contact) {
                /* [AlexZ] Здесь случается такое что контакт может быть "удалён" (т.е. его deleted_at != NULL) и поэтому он глобально отфильтровывается SQL-фильтром.
                           Фильтр отключать не хочется. Поэтому Doctrine  "спотыкается" при выдаче ФИО/города контакта, но с Id всё в порядке, Doctrine позволяет получить Id.
                           Поскольку на фронте будут проблемы если мы не передадим в JSON ФИО и город, то мы, когда "споткнёмся" об Exception, заполним эти поля заглушкой "Удалён"
                           (перевод есть в messages.ru.yaml). Думаю заглушки "удалён" вполне достаточно, ведь контакт удалён, нахрена нам знать детали - ФИО/город.
                 */
                try {
                    $normalized["contact"]["id"] = $contact->getId();
                    $normalized["contact"]["owner_id"] = $contact->getOwner()->getId();
                    $normalized["contact"]["first_name"] = $contact->getFirstName();
                    $normalized["contact"]["last_name"] = $contact->getLastName();
                    $normalized["contact"]["middle_name"] = $contact->getMiddleName();
                    $normalized["contact"]["city"] = $contact->getCity();
                } catch (Exception $e) {
                    $normalized["contact"] = null;
                }
            }
        }

        if ($this->hasContextOption("owner")) {
            $owner = $object->getOwner();

            $normalized["owner"] = null;
            try {
                if ($owner instanceof User) {
                    $normalized["owner"]["id"] = $owner->getId();
                    $normalized["owner"]["first_name"] = $owner->getFirstName();
                    $normalized["owner"]["last_name"] = $owner->getLastName();
                    $normalized["owner"]["middle_name"] = $owner->getMiddleName();
                }
            } catch (Exception $exception) {
                $normalized["owner"] = null;
            }
        }

        // converting to timestamp
        $keys = [
            "call_start_time",
            "call_end_time",
            "session_start_time",
            "session_end_time",
            "created_at"
        ];

        foreach ($keys as $key) {
            if ($normalized[$key] instanceof DateTime) {
                $normalized[$key] = $normalized[$key]->getTimestamp();
            }
        }
        // Transformation
        if ($this->hasContextOption("transform")) {
            // [AlexZ] ушёл от использования array_map т.к. можно напрямую модифицирвать массив, ведь у нас только 1 массив, а array_map хорош когда мы модифицируем несколько массивов
            $normalized["call_duration"] = (int)$normalized["call_end_time"] - (int)$normalized["call_start_time"];
            unset($normalized["call_start_time"]);
            unset($normalized["call_end_time"]);

            $normalized["session_duration"] = (int)$normalized["session_end_time"] - (int)$normalized["session_start_time"];
            unset($normalized["session_start_time"]);
            unset($normalized["session_end_time"]);
        }
        return $normalized;
    }

    /**
     * Проверка опции/параметра в контексте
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
        return $data instanceof ContactHistory;
    }

    /**
     * @return bool
     */
    public function hasCacheableSupportsMethod(): bool
    {
        return true;
    }

}
