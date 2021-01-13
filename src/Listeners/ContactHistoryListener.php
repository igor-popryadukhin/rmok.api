<?php


namespace Src\Listeners;
use Src\Entity\ContactHistory;
use Src\Service\WebHookService;

use DateTime;
/**
 * Class ContactHistoryListener
 * @package Src\Listeners
 */
class ContactHistoryListener
{

    /**
     * @param  ContactHistory $entity
     */
    public function preFlush ($entity) {
        if ($entity instanceof ContactHistory) {
            if($entity->getStatus() != null){
                $contact = $entity->getContact();
                $url     = $contact->getProject()->getOrganization()->getWebHookFirst();

                $data =
                    [
                        'type' => $entity->getType(),
                        'lead' =>[
                            'external_id'        => $contact->getExternalId()
                        ],
                        'call' =>[
                            'session_start_time' => $entity->getSessionStartTime(), //->getTimestamp(),
                            'session_end_time'   => $entity->getSessionEndTime(),   //->getTimestamp(),
                            'start_time'         => $entity->getCallStartTime(),    //->getTimestamp(),
                            'end_time'           => $entity->getCallEndTime(),      //->getTimestamp(),
                            'direction'          => $entity->getDirection(),
                            'status'             => $entity->getStatus(),
                            'comment'            => $entity->getComment()
                        ]
                    ];

                $whService = new WebHookService();
                $whService ->sendContactHistory($url,$data);
            }
        }
    }
}