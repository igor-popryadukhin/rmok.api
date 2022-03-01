<?php

namespace App\Service;

use App\DBAL\ContactDetailsType;
use App\Entity as Entity;
use App\Exception\Http\BadRequestException;
use Doctrine\Common\Collections\Criteria;
use PhpOffice as PhpOffice;
use SplFileInfo;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Component\Validator\Constraints as Assert;

/**
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class ContactsExport extends AbstractService
{
    private array $color_collection = [];
    private Criteria $contact_details_phone_criteria;

    public function __construct()
    {
        $this->contact_details_phone_criteria = Criteria::create()
            ->andWhere(Criteria::expr()
                ->eq("type", ContactDetailsType::PHONE));
    }


    /**
     * @param \Symfony\Component\HttpFoundation\Request $request
     *
     * @return \Symfony\Component\HttpFoundation\BinaryFileResponse
     * @throws \App\Exception\Http\BadRequestException
     * @throws \PhpOffice\PhpSpreadsheet\Writer\Exception
     */
    public function export(Request $request): BinaryFileResponse
    {
        $this->validateRequest($request);

        $spreadsheet = new PhpOffice\PhpSpreadsheet\Spreadsheet();
        $workSheet = $spreadsheet->getActiveSheet();

        // Формирую заголовок
        $workSheet->fromArray([
            "ФИО *",
            "Номера *",
            "Теги",
            "Проект",
            "Результат",
            "Город",
            "Регион",
            "Адрес",
            "Примечание",
            "Менеджер",
            "Временная зона",
            "Дата создания",
        ])->getStyle("A1:L1")
            ->getFont()
            ->setBold(true);

        $iterator = $this->getEntityManager()
            ->getRepository(Entity\Contact::class)
            ->toIterable(Criteria::create()
                ->andWhere(Criteria::expr()->in("id", $request->get("ids"))));

        $rowIndex = 2;
        while ($iterator->valid()) {
            /** @var \App\Entity\Contact $contact */
            $contact = $iterator->current();

            $normalized = $this->normalize($contact);

            $rgba = strtoupper(ltrim(($contact->getLastStatus()?->getGroup()?->getColor() ?? "#000000F5"), "#"));
            if (strlen($rgba) == 6) {
                $rgba = "FF" . $rgba;
            } else {
                $rgba = substr($rgba, 6, 8) . substr($rgba, 0, 6);
            }

            $workSheet
                ->fromArray($normalized, null, "A$rowIndex")
                ->getStyle("E$rowIndex")
                ->getFont()
                ->setColor($this->colorInstance($rgba));

            // Задаю тип ячейкам
            foreach ($normalized as $column => $contact) {
                $workSheet->getCellByColumnAndRow($column + 1, $rowIndex)
                    ->setDataType(PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            }

            $rowIndex = $rowIndex + 1;

            $iterator->next();
            unset($contact);
        }

        // Автоматическое вычисление ширины столбцов.
        $workSheet->getColumnDimension("A")->setAutoSize(true);
        $workSheet->getColumnDimension("B")->setAutoSize(true);
        $workSheet->getColumnDimension("C")->setAutoSize(true);
        $workSheet->getColumnDimension("D")->setAutoSize(true);
        $workSheet->getColumnDimension("E")->setAutoSize(true);
        $workSheet->getColumnDimension("F")->setAutoSize(true);
        $workSheet->getColumnDimension("G")->setAutoSize(true);
        $workSheet->getColumnDimension("H")->setAutoSize(true);
        $workSheet->getColumnDimension("J")->setAutoSize(true);
        $workSheet->getColumnDimension("K")->setAutoSize(true);
        $workSheet->getColumnDimension("L")->setAutoSize(true);

        $fileName = $this->writeToFile($spreadsheet, $request->get("format", "xlsx"));

        $spl = new SplFileInfo($fileName);
        $attachment_name = sprintf("%s.%s", "file", $spl->getExtension());

        $binaryResponse = new BinaryFileResponse($fileName, Response::HTTP_OK, [
            "File-Name" => $attachment_name
        ]);
        $binaryResponse->setPublic();
        $binaryResponse->setMaxAge(0);
        $binaryResponse->setContentDisposition(ResponseHeaderBag::DISPOSITION_ATTACHMENT, $attachment_name);

        return $binaryResponse;
    }

    /**
     * Записывает книгу на диск.
     *
     * @param \PhpOffice\PhpSpreadsheet\Spreadsheet $spreadsheet
     * @param int                                   $user_id
     * @param string                                $format
     *
     * @return string
     * @throws \PhpOffice\PhpSpreadsheet\Writer\Exception
     */
    private function writeToFile(
        PhpOffice\PhpSpreadsheet\Spreadsheet $spreadsheet,
        string                               $format
    ): string
    {
        $path = sys_get_temp_dir();

        // Имя файла
        $fileName = sprintf("%s.%s", uniqid("contacts_", true), $format);
        $pFilename = "$path/$fileName";

        // Сохраняю файл.
        $writer = PhpOffice\PhpSpreadsheet\IOFactory::createWriter($spreadsheet, ucfirst(strtolower($format)));
        $writer->save($pFilename);

        return $pFilename;
    }

    /**
     * Нормализует данные.
     *
     *
     * @param \App\Entity\Contact $item
     *
     * @return array
     */
    private function normalize(Entity\Contact $item): array
    {
        $arr[] = $item->getFullName();
        $arr[] = join(",", $item->getContactDetails()
            ->matching($this->contact_details_phone_criteria)
            ->map(function (Entity\ContactDetails $details) {
                return $details->getValue();
            })->toArray());
        $arr[] = join(",", $item->getTags()->map(function (Entity\ContactTag $item) {
            return $item->getName();
        })->toArray());
        $arr[] = $item->getProject()?->getName() ?? "";
        $arr[] = $item->getLastStatus()?->getName() ?? "";
        $arr[] = $item->getCity();
        $arr[] = $item->getRegion();
        $arr[] = $item->getAddress();
        $arr[] = $item->getNotes();
        $arr[] = $item?->getOwner()?->getFullName() ?? "";

        if ($item->getTimezone() instanceof Entity\TimeZone) {
            $arr[] = $item->getTimezone()->getName();
        } else {
            $arr[] = null;
        }

        $arr[] = $item->getCreatedAt()->format("Y.m.d H:i:s");

        unset($contactDetailsCriteria);

        return $arr;
    }

    /**
     * Создаёт объект класса PhpOffice\PhpSpreadsheet\Style\Color и возвращает его.
     * Повторные вызовы функции с одинаковыми аргументами не создаёт новые экземпляры.
     *
     * @param string|null $argb
     *
     * @return \PhpOffice\PhpSpreadsheet\Style\Color
     */
    private function colorInstance(?string $argb): PhpOffice\PhpSpreadsheet\Style\Color
    {
        if (!array_key_exists($argb, $this->color_collection)) {
            $this->color_collection[$argb] = new PhpOffice\PhpSpreadsheet\Style\Color($argb);
        }
        return $this->color_collection[$argb];
    }

    /**
     * @param \Symfony\Component\HttpFoundation\Request $request
     *
     * @return void
     * @throws \App\Exception\Http\BadRequestException
     */
    private function validateRequest(Request $request): void
    {
        $violations = $this->validator
            ->validate(
                $request->request->all(),
                new Assert\Collection([
                    "fields" => [
                        "ids" => [
                            new Assert\Required()
                        ],
                        "format" => [
                            new Assert\Required(),
                            new Assert\Choice([
                                "choices" => ["xls", "xlsx", "ods", "csv", "html", "tcpdf", "dompdf", "mpdf"],
                                "multiple" => false
                            ])
                        ],
                    ]
                ])
            );


        if (count($violations) > 0) {
            $errors = [];
            foreach ($violations as $violation) {
                $errors[] = [
                    "property_name" => $violation->getPropertyPath(),
                    "value" => $violation->getInvalidValue(),
                    "message" => $violation->getMessage(),
                    "code" => $violation->getCode()
                ];
            }

            throw new BadRequestException("Bad Request", "bad_request", $errors);
        }
    }
}