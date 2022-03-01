<?php


namespace App\Component\CommandBus\Command\Contact;


use App\Component\CommandBus\AbstractCommand;
use App\Component\CommandBus\CommandBusBeforeHandle;
use App\Component\CommandBus\CommandBusHandleInterface;
use App\Component\CommandBus\CommandBusValidator;
use App\Component\CommandBus\Input\InputInterface;
use App\Component\CommandBus\Output\OutputInterface;
use App\Entity as Entity;
use App\Exception\Http\BadRequestException;
use DateInterval;
use DatePeriod;
use DateTime;
use Doctrine\Common\Collections\Criteria;
use PhpOffice as PhpOffice;
use SplFileInfo;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Component\Validator\Constraints as Assert;


/**
 *
 */
class ContactExport
    extends AbstractCommand
    implements CommandBusHandleInterface, CommandBusValidator, CommandBusBeforeHandle
{
    use MatchAgainst;

    private array $colorCollection = [];

    /**
     *
     * @param InputInterface $input
     *
     * @return void
     * @throws BadRequestException
     */
    public function validate(InputInterface $input)
    {
        $violations = $this->validator
            ->validate(
                $input->getParameters(),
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
            $this->throwBadRequest($violations);
        }
    }

    /**
     * @param \App\Component\CommandBus\Input\InputInterface $input
     *
     * @return void
     * @throws \Exception
     */
    public function beforeHandle(InputInterface $input)
    {
        if ($input->hasParameter("q")) {
            if (preg_match("/^[0-9+]+/s", $input->getParameter("q"))) {
                // Если номер телефона
                $input->setParameter("q_by_phone", $input->getParameter("q"));
                $input->removeParameter("q");
            } else {
                $input->setParameter("q", $this->maEq($input->getParameter("q")));
            }
        }

        if ($input->hasParameter("contact_created_at")) {
            $createdAtInput = $input->getParameter("contact_created_at");
            if (is_array($createdAtInput) && count($createdAtInput) > 1) {
                $date1 = new DateTime($createdAtInput[0]);
                $date2 = new DateTime($createdAtInput[1]);

                if ($date1 > $date2) {
                    $date2->setTime(0, 0);
                    $date1->setTime(23, 59, 59);
                    $input->setParameter("contact_created_at", new DatePeriod($date2, new DateInterval("P1D"), $date1));
                } else {
                    $date1->setTime(0, 0);
                    $date2->setTime(23, 59, 59);
                    $input->setParameter("contact_created_at", new DatePeriod($date1, new DateInterval("P1D"), $date2));
                }
            } elseif (is_array($createdAtInput) && count($createdAtInput) === 1) {
                $date1 = new DateTime($createdAtInput[0]);
                $date2 = new DateTime($createdAtInput[0]);

                $date1->setTime(0, 0);
                $date2->setTime(23, 59, 59);
                $input->setParameter("contact_created_at", new DatePeriod($date1, new DateInterval("P1D"), $date2));
            }
        }

        if ($input->hasParameter("calling")) {
            switch ($input->getParameter("calling")) {
                case "yes":
                    $input->setParameter("calling", true);
                    break;
                case "no":
                    $input->setParameter("calling", false);
            }
        }
    }

    /**
     * @param InputInterface  $input
     * @param OutputInterface $output
     *
     * @throws \Exception
     */
    public function handle(InputInterface $input, OutputInterface $output)
    {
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
                ->andWhere(Criteria::expr()->in("id", $input->getParameter("ids"))));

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

        $fileName = $this->writeToFile($spreadsheet, $input->getParameter("format", "xlsx"));

        $spl = new SplFileInfo($fileName);
        $attachment_name = sprintf("%s.%s", "file", $spl->getExtension());

        $binaryResponse = new BinaryFileResponse($fileName, Response::HTTP_OK, [
            "File-Name" => $attachment_name
        ]);
        $binaryResponse->setPublic();
        $binaryResponse->setMaxAge(0);
        $binaryResponse->setContentDisposition(ResponseHeaderBag::DISPOSITION_ATTACHMENT, $attachment_name);

        $output->write($binaryResponse);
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
            ->map(function (Entity\ContactDetails $details) {
                return sprintf("%s:%s", $details->getType(), $details->getValue());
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
        if (!array_key_exists($argb, $this->colorCollection)) {
            $this->colorCollection[$argb] = new PhpOffice\PhpSpreadsheet\Style\Color($argb);
        }
        return $this->colorCollection[$argb];
    }
}
