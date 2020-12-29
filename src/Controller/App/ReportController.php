<?php

namespace Src\Controller\App;

use DateInterval;
use DateTime;
use Src\Classes\AbstractController;
use Src\Classes\DateRange;
use Src\Exception\Http\BadRequestException;
use Src\Repository\ContactHistoryRepository;
use Src\Validator\PropertyValidator\PropertyValidator;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Serializer\Exception\ExceptionInterface;
use Symfony\Component\Serializer\Normalizer\AbstractNormalizer;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Class ReportController
 * @package Src\Controller\App
 * @Route("/reports")
 */
class ReportController extends AbstractController
{
	/**
	 * @Route(
	 *     path="/pie",
	 *     methods={"GET"}
	 *     )
	 * @param Request $request
	 * @param ContactHistoryRepository $contactHistoryRepository
	 * @param PropertyValidator $propertyValidator
	 * @return JsonResponse
	 * @throws BadRequestException
	 */
    public function pie(
    	Request $request,
		ContactHistoryRepository $contactHistoryRepository,
		PropertyValidator $propertyValidator
	): JsonResponse
	{
		// Преобразование TIMESTAMP в DateTime
		$dateStart = new DateTime();
		$dateEnd = new DateTime();
		switch ($dateString = $request->get("date", "today")) {
			case "today": {
				// Сегодня
				$dateStart->setTime(0, 0);
				$dateEnd->setTime(23, 59,59);
				break;
			}
			case "yesterday": {
				// Вчера
				$dateStart->sub(new DateInterval("P1D"));
				$dateStart->setTime(0, 0);
				$dateEnd->sub(new DateInterval("P1D"));
				$dateEnd->setTime(23, 59,59);
				break;
			}
			case "this_week": {
				// Эта неделя
				$dateStart->sub(new DateInterval("P1W"));
				$dateStart->setTime(0, 0);
				$dateEnd->setTime(23, 59,59);
				break;
			}
			case "last_week": {
				// На прошлой неделе
				$dateStart->sub(new DateInterval("P2W"));
				$dateStart->setTime(0, 0);
				$dateEnd->sub(new DateInterval("P1W"));
				$dateEnd->setTime(23, 59,59);
				break;
			}
			case "month": {
				// Месяц
				$dateStart->sub(new DateInterval("P1M"));
				$dateStart->setTime(0, 0);
				$dateEnd->setTime(23, 59,59);
				break;
			}
			default: {
				$propertyValidator->validate($request->query->all(), [
					"date" => [
						new Assert\Type(["type" => "string"]),
						new Assert\Regex(["pattern" => "/\d+,\d+$/m"])]
				], null,  true);

				list($timestampStart, $timestampEnd) = explode(",", $dateString, 2);
				$dateStart->setTimestamp($timestampStart);
				$dateEnd->setTimestamp($timestampEnd);
				$dateEnd->setTime(23, 59,59);
			}
		}

		// $dateRange диапазон времени
		$dateRange = new DateRange($dateStart, $dateEnd);

		$contactCreatedAt = null;

		if ($request->query->has("contact_created_at")) {
			$contactCreatedAt = new DateTime();
			$contactCreatedAt->setTimestamp($request->get("contact_created_at"));
		}

		// Pie chart
		if ($contactCreatedAt instanceof DateTime) {
			$pie = $contactHistoryRepository->pieCalls(
				null,
				$request->get("owner_id", 0),
				$contactCreatedAt
			);
		} else {
			$pie = $contactHistoryRepository->pieCalls($dateRange, $request->get("owner_id", 0));
		}

		$pieLabels = [];
		$pieSeries = [];
		$pieColors = [];
		foreach ($pie as $item) {
			$pieLabels[] = sprintf("%s — %d", $item["status"], (int)$item["count"]);
			$pieSeries[] = (int)$item["count"];
			$pieColors[] = $item["status_color"];
		}


		// Всего сделано звонков
		$totalCalls = $contactHistoryRepository->totalCalls(
			$dateRange,
			$request->get("owner_id", 0),
			$contactCreatedAt
		);
		// Всего клиентов прозвонено
		$totalClients = $contactHistoryRepository->totalClients(
			$dateRange,
			$request->get("owner_id", 0),
			$contactCreatedAt
		);


		return $this->json([
            "total_calls" 	=> $totalCalls,					// Общее количество звонков
            "total_clients" => $totalClients,				// Всего клиентов
            "pie_chart" 	=> [							// Круговая диаграмма
            	"labels" 	=> $pieLabels,
            	"series" 	=> $pieSeries,
            	"colors" 	=> $pieColors
			],
        ]);
    }


	/**
	 * @Route(
	 *     path="/history",
	 *     methods={"GET"}
	 *   )
	 * @param Request $request
	 * @param ContactHistoryRepository $contactHistoryRepository
	 * @param NormalizerInterface $normalizer
	 * @param PropertyValidator $propertyValidator
	 * @return JsonResponse
	 * @throws ExceptionInterface
	 * @throws BadRequestException
	 */
	public function getHistory(
		Request $request,
		ContactHistoryRepository $contactHistoryRepository,
		NormalizerInterface $normalizer,
		PropertyValidator $propertyValidator
	): JsonResponse
	{
		// Преобразование TIMESTAMP в DateTime
		$dateStart = new DateTime();
		$dateEnd = new DateTime();
		switch ($dateString = $request->get("date", "today")) {
			case "today": {
				// Сегодня
				$dateStart->setTime(0, 0);
				$dateEnd->setTime(23, 59,59);
				break;
			}
			case "yesterday": {
				// Вчера
				$dateStart->sub(new DateInterval("P1D"));
				$dateStart->setTime(0, 0);
				$dateEnd->sub(new DateInterval("P1D"));
				$dateEnd->setTime(23, 59,59);
				break;
			}
			case "this_week": {
				// Эта неделя
				$dateStart->sub(new DateInterval("P1W"));
				$dateStart->setTime(0, 0);
				$dateEnd->setTime(23, 59,59);
				break;
			}
			case "last_week": {
				// На прошлой неделе
				$dateStart->sub(new DateInterval("P2W"));
				$dateStart->setTime(0, 0);
				$dateEnd->sub(new DateInterval("P1W"));
				$dateEnd->setTime(23, 59,59);
				break;
			}
			case "month": {
				// Месяц
				$dateStart->sub(new DateInterval("P1M"));
				$dateStart->setTime(0, 0);
				$dateEnd->setTime(23, 59,59);
				break;
			}
			default: {
				$propertyValidator->validate($request->query->all(), [
					"date" => [
						new Assert\Type(["type" => "string"]),
						new Assert\Regex(["pattern" => "/\d+,\d+$/m"])]
				], null,  true);

				list($timestampStart, $timestampEnd) = explode(",", $dateString, 2);
				$dateStart->setTimestamp($timestampStart);
				$dateEnd->setTimestamp($timestampEnd);
				$dateEnd->setTime(23, 59,59);
			}
		}

		// $dateRange диапазон времени
		$dateRange = new DateRange($dateStart, $dateEnd);

		$orderBy = [];
		if ($request->query->has("history_sort_by")) {
			$orderBy[$request->get("history_sort_by", "created_at")] = $request->get("history_sort_direction", "ASC");
		}

		$contactCreatedAt = null;

		if ($request->query->has("contact_created_at")) {
			$contactCreatedAt = new DateTime();
			$contactCreatedAt->setTimestamp($request->get("contact_created_at"));
		}

		// В зависимости от передаваемого параметра type меняется результат ответа
		// type = 'last' - Результат по последним вызовам
		// type = 'all'	 - Результат по всем вызовам
		if ($request->get("type", "last") === "last") {
			// Поиск исторических данных о звонках в разрезе дат
			// $dateRange обязательный параметр
			// В результате получим массив с двумя ключами count и items
			$contactHistoryResult = $contactHistoryRepository->findLastCallByDateRange(
				$dateRange,
				$request->get("owner_id", 0),
				$orderBy,
				$contactCreatedAt,
				$request->get("offset", 0),
				$request->get("count", 10)
			);
		} elseif ($request->get("type", "all") === "all") {

			// Поиск исторических данных о звонках в разрезе дат
			// $dateRange обязательный параметр
			// В результате получим массив с двумя ключами count и items
			$contactHistoryResult = $contactHistoryRepository->findAllCallByDateRange(
				$dateRange,
				$request->get("owner_id", 0),
				$orderBy,
				$contactCreatedAt,
				$request->get("offset", 0),
				$request->get("count", 10)
			);
		}


		$contactHistoryCount = $contactHistoryResult["count"];
		$contactHistoryItems = $contactHistoryResult["items"];

		// Нормализую данные
		$contactHistoryNormalized = $normalizer->normalize($contactHistoryItems, "json", [
			AbstractNormalizer::ATTRIBUTES => [
				"id",
				"callStartTime",
				"sessionStartTime",
				"sessionEndTime",
				"callEndTime",
				"direction",
				"status",
				"statusColor",
				"comment",
				"type",
				"target",
				"createdAt",
				"audioRecordingId",
				"owner" => [
					"id",
					"firstName",
					"lastName",
					"middleName"
				],
				"contact" => [
					"id",
					"firstName",
					"lastName",
					"middleName",
					"city"
				]
			],

			AbstractNormalizer::CALLBACKS => [
				"sessionStartTime" => function ($inner) {
					if ($inner instanceof DateTime) {
						return $inner->getTimestamp();
					}
					return $inner;
				},

				"sessionEndTime" => function ($inner) {
					if ($inner instanceof DateTime) {
						return $inner->getTimestamp();
					}
					return $inner;
				},

				"callStartTime" => function ($inner) {
					if ($inner instanceof DateTime) {
						return $inner->getTimestamp();
					}
					return $inner;
				},

				"callEndTime" => function ($inner) {
					if ($inner instanceof DateTime) {
						return $inner->getTimestamp();
					}
					return $inner;
				},

				"createdAt" => function ($inner) {
					if ($inner instanceof DateTime) {
						return $inner->getTimestamp();
					}
					return $inner;
				}
			]
		]);

		// Простые математические операции
		// Из большего вычитаем меньшее, получаем разницу.
		// Это и есть время звонка/сессии в секундах
		foreach ($contactHistoryNormalized as $key => $item) {
			$contactHistoryNormalized[$key]["call_duration"] = $item["call_end_time"] - $item["call_start_time"];
			// Удаляю ненужные данные из массива
			unset(
				$contactHistoryNormalized[$key]["call_end_time"],
				$contactHistoryNormalized[$key]["call_start_time"]
			);

			$contactHistoryNormalized[$key]["session_duration"] = $item["session_end_time"] - $item["session_start_time"];
			// Удаляю ненужные данные из массива
			unset(
				$contactHistoryNormalized[$key]["session_end_time"],
				$contactHistoryNormalized[$key]["session_start_time"]
			);
		}

		return $this->json([
			"count" => $contactHistoryCount,		// Всего элементов в истории
			"items" => $contactHistoryNormalized,	// Элементы истории
		]);
	}
}
