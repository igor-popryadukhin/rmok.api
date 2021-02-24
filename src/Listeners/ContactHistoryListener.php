<?php


namespace Src\Listeners;

use DateInterval;
use DateTime;
use Doctrine\ORM\EntityManagerInterface;
use Exception;
use InvalidArgumentException;
use Psr\Log\LoggerInterface;
use Src\DBAL\ContactHistoryType;
use Src\Entity\ContactHistory;
use Src\Entity\Status;
use Src\Entity\Task;
use Src\Service\WebHookService;
use Symfony\Component\Security\Core\Security;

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
		private EntityManagerInterface $entityManager;
		protected Security $security;
		private LoggerInterface $logger;

		/**
		 * ContactHistoryListener constructor.
		 *
		 * @param EntityManagerInterface $entityManager
		 */
		public function __construct(EntityManagerInterface $entityManager, Security $security, LoggerInterface $logger)
		{
				$this->entityManager = $entityManager;
				$this->security = $security;
				$this->logger = $logger;
		}


		/**
		 * @param ContactHistory $contactHistory
		 */
		public function prePersist(ContactHistory $contactHistory)
		{
				if ($contactHistory->getStatus() instanceof Status) {
						foreach ($contactHistory->getStatus()->getActions() as $action) {
								try {
										$this->executeAction($action, $contactHistory);
								} catch (Exception $exception) {
										$this->logger->critical($exception->getMessage());
								}
						}
				}
		}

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
		public function postLoad(ContactHistory $entity)
		{
				$this->oldStatus = $entity->getStatus();
		}

		/**
		 * @param $contactHistory
		 */
		public function postUpdate(ContactHistory $contactHistory)
		{
				/*
				 * todo:
				 * 	Имейте в виду, что если выполнить серию обновлений
				 * 	То повторно будут выполнены все доступные действия.
				 */
				if ($contactHistory->getStatus() instanceof Status) {
						foreach ($contactHistory->getStatus()->getActions() as $action) {
								try {
										$this->executeAction($action, $contactHistory);
								} catch (Exception $exception) {
										$this->logger->critical($exception->getMessage());
								}
						}
				}

				if ($contactHistory->getStatus() instanceof Status) {
						try {
								$contact = $contactHistory->getContact();
								$url = $contact->getProject()->getOrganization()->getWebHookFirst();

								// На случай если конечная точка не установлена
								if (!empty($url)) {
										$data =
											[
												'type' => $contactHistory->getType(),
												'lead' => [
													'external_id' => $contact->getExternalId()
												],
												'call' => [
													'session_start_time' => $contactHistory->getSessionStartTime(), //->getTimestamp(),
													'session_end_time' => $contactHistory->getSessionEndTime(),   //->getTimestamp(),
													'start_time' => $contactHistory->getCallStartTime(),    //->getTimestamp(),
													'end_time' => $contactHistory->getCallEndTime(),      //->getTimestamp(),
													'direction' => $contactHistory->getDirection(),
													'status' => $contactHistory->getStatus()->getName(),
													'comment' => $contactHistory->getComment()
												]
											];

										$whService = new WebHookService();
										$whService->sendContactHistory($url, $data);
								}
						} catch (Exception $exception) {
								$this->logger->critical($exception->getMessage(), $data);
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
					$a->getActions() === $a->getActions() &&
					$a->getId() === $a->getId();
		}


		private function executeAction($action, ContactHistory $contactHistory)
		{
				if (!key_exists("type", $action)) {
						throw new InvalidArgumentException("Не задан тип действия.");
				}
				if (!key_exists("data", $action)) {
						throw new InvalidArgumentException("Данные действия недействительны.");
				}

				switch ($action["type"]) {
						case "create_task":
								$this->createTask($action["data"], $contactHistory);
								break;
						case "send_email":
								$this->sendEmail($action["data"], $contactHistory);
								break;
				}
		}

		/**
		 * @param $data
		 * @param ContactHistory $contactHistory
		 *
		 * @throws Exception
		 */
		private function createTask($data, ContactHistory $contactHistory)
		{
				if (!key_exists("type", $data)) {
						throw new InvalidArgumentException("Не задан тип действия.");
				}

				if (!key_exists("unit", $data)) {
						throw new InvalidArgumentException("Не задана единица измерения.");
				}

				if (!key_exists("value", $data)) {
						throw new InvalidArgumentException("Не задано значение.");
				}

				if (!key_exists("description", $data)) {
						throw new InvalidArgumentException("Не задано описание.");
				}

				$task = new Task();
				$task->setType($data["type"]);
				$task->setDescription($data["description"]);
				$task->setAuthor($contactHistory->getOwner());
				$task->setPerformer($contactHistory->getOwner());
				$task->setContact($contactHistory->getContact());
				$task->setOrganization($contactHistory->getOwner()->getOrganization());
				$task->setProject($contactHistory->getContact()->getProject());

				$dts = "";
				if ($data["unit"] === "day") {
						$dts = sprintf("P%sD", $data["value"]);
				} elseif ($data["unit"] === "hour") {
						$dts = sprintf("PT%sH", $data["value"]);
				} elseif ($data["unit"] === "minute") {
						$dts = sprintf("PT%sS", $data["value"] * 60);
				} elseif ($data["unit"] === "second") {
						$dts = sprintf("PT%sS", $data["value"]);
				} else {
						$dts = sprintf("P%sH", 1);
				}

				$plannedFor = new DateTime();
				$plannedFor->add(new DateInterval($dts));
				$task->setPlannedFor($plannedFor);

				$this->entityManager->persist($task);
				$this->entityManager->flush();
		}

		private function sendEmail($data, ContactHistory $contactHistory)
		{

		}
}