<?php


namespace Src\Listeners;

use Src\Entity\ContactHistory;
use Src\Entity\Status;
use Src\Service\WebHookService;

/**
 * Слушатель
 *
 * Class ContactHistoryListener
 *
 * @package Src\Listeners
 */
class ContactHistoryListener
{

    private ?Status $oldStatus = null;

	/**
	 * @param $entity
	 */
	public function postPersist(ContactHistory $entity)
	{
		$s = $entity;
	}

	/**
	 * @param $entity
	 */
	public function postLoad (ContactHistory $entity)
	{
		$this->oldStatus = $entity->getStatus();
	}

	/**
	 * @param $entity
	 */
	public function postUpdate(ContactHistory $entity)
	{
		if (($this->oldStatus instanceof Status) and ($entity->getStatus() instanceof Status)) {
			if ($this->oldStatus->getId() != $entity->getStatus()->getId()) {
				// Если изменили статус
				$action = $entity->getStatus()->getAction();
			}
		}

        if($entity->getStatus() != null){
            $contact = $entity->getContact();
            $url     = $contact->getProject()->getOrganization()->getWebHookFirst();

            // На случай если конечная точка не установлена
            if (!empty($url)) {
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
					  'status'             => $entity->getStatus()->getName(),
					  'comment'            => $entity->getComment()
					]
				  ];

				$whService = new WebHookService();
				$whService ->sendContactHistory($url,$data);
			}
        }
	}

	/**
	 * Сравнение двух объектов класса Status
	 *
	 * В случае идентичности, метод вернёт истину
	 *
	 * @param Status|null $a
	 * @param Status|null $b
	 *
	 * @return bool
	 */
	private function compareStatusEntity(?Status $a, ?Status $b): bool
	{
		if (!($a instanceof Status) and !($b instanceof Status)) {
			return false;
		}

		return $a->getName() === $a->getName() &&
			$a->getAction() === $a->getAction() &&
			$a->getId() === $a->getId();
	}

}