<?php


namespace Src\Listeners;
use Src\Entity\ContactHistory;
use Src\Entity\Contact;
use Src\Entity\Organization;
use Src\Service\WebHookService;
use Symfony\Component\Serializer\Normalizer\AbstractNormalizer;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;
/**
 * Class ContactHistoryListener
 * @package Src\Listeners
 */
class ContactHistoryListener
{
    /**
     * @param $entity
     */
    /** @var NormalizerInterface|null */
    private  $normalizer;



    /*
    * @param NormalizerInterface $normalizer
    */
    public function __construct(
        NormalizerInterface $normalizer
    ) {
        $this->normalizer = $normalizer;
    }

    public function preFlush ($entity) {
        if ($entity instanceof ContactHistory) {
            $contact = $entity->getContact();
            $url     = $contact ->getProject()->getOrganization()->getWebHookFirst();

            $contactHistoryNormalized = $this->normalizer->normalize($entity, "json", [
                AbstractNormalizer::ATTRIBUTES => [
                    'session_start_time' ,
                    'session_end_time'  ,
                    'start_time'  ,
                    'end_time'   ,
                    'direction',
                    'type',
                    'status'
                ]
            ]);

            $data =
                [
                    'type' => $entity->getType(),
                    'lead' =>[
                        'external_id'        => $contact->getExternalId()
                    ],
                    'call' =>$contactHistoryNormalized


                      /* [
                        'session_start_time' => $entity->getSessionStartTime(),
                        'session_end_time'   => $entity->getSessionEndTime(),
                        'start_time'         => $entity->getStartTime(),
                        'end_time'           => $entity->getEndTime(),
                        'direction'          => $entity->getDirection(),
                        'type'               => $entity->getType()


                    ]*/
                ];
            file_put_contents('oko.txt',var_export($data,true),FILE_APPEND);
        }
    }


}