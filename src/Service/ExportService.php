<?php

namespace Src\Service;


use Doctrine\Common\Collections\ArrayCollection;
use PhpOffice\PhpSpreadsheet\Exception;
use PhpOffice\PhpSpreadsheet\Settings;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Csv;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Src\Entity\Contact;
use Src\Entity\ContactPhone;
use Symfony\Component\Cache\Adapter\RedisAdapter;
use Symfony\Component\Cache\Psr16Cache;

/**
 * Сервис для формирования файлов в формате xlsx (csv), пока заточен под контакты
 *
 * @TODO    Сделать универсальное решение
 *
 * Class ExportService
 *
 * @package Src\Service
 */
class ExportService
{

    // Стили для таблиц
    protected array $style = [
        // Стили для шапки таблицы
        'header' => [
            // Выравнивание
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_LEFT,
                'vertical' => Alignment::VERTICAL_CENTER
            ],
            // Заполнение цветом
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'color' => ['argb' => '00CFCFCF'],
            ]
        ],
    ];

    // Ширина колонки 1px == 0.1428
    protected array $colWidth = [
        '100' => 14.28,
        '150' => 21.42,
        '200' => 28.56,
        '260' => 37.128,
        '300' => 42.84,
        '350' => 49.98
    ];

    protected Spreadsheet $spreadsheet;

    protected array $data = [];

    public function __construct()
    {
        $this->spreadsheet = new Spreadsheet();

        $cacheRedis = new RedisAdapter(
        // Настройка коннекта для теста. Нужно брать из конфига
            RedisAdapter::createConnection('redis://localhost:6379'),
            $namespace = '',
            $defaultLifetime = 600 // 10 мин
        );
        $cache = new Psr16Cache($cacheRedis);
        Settings::setCache($cache);
    }

    /**
     * Подготовка данных
     *
     * @param ArrayCollection $data
     *
     * @return $this
     */
    public function setData(ArrayCollection $data): ExportService
    {
        $criteria[] = [
            'Контакт',
            'Направление вызова',
            'Телефон, на который звонили',
            'Комментарий',
            'Регион',
            'Город',
            'Адрес',
            'Описание организации',
            'Дата',
            'Статус события',
            'Сотрудник'
        ];

        /** @var Contact  $val */
        foreach ($data as $val) {
            $criteria[] = [
                $val->getLastName() . ' ' . $val->getFirstName() . ' ' . $val->getMiddleName(),
                $val->getRegion(),
                implode(", ", $val->getPhones()->map(function (ContactPhone $contact) {
                    return $contact->getRaw();
                })->toArray()),
                "",
                $val->getRegion(),
                $val->getCity(),
                $val->getAddress(),
                "",
                $val->getCreatedAt(),
                "",
                $val->getOwner()->getLastName() . ' ' . $val->getOwner()->getFirstName() . ' ' . $val->getOwner()->getMiddleName()
            ];
        }

        $this->data = $criteria;

        return $this;
    }

    /**
     * Генерация файла в формате xlsx
     *
     * @return false|string
     * @throws \PhpOffice\PhpSpreadsheet\Writer\Exception
     * @throws Exception
     */
    public function generateXlsx()
    {

        $this->spreadsheet->createSheet();
        $this->spreadsheet->setActiveSheetIndex(0)->setTitle("Контакты")
            ->fromArray($this->data)
            ->freezePane('A2');

        $sheet = $this->spreadsheet->getActiveSheet();
        $sheet->setSelectedCell("A1");

        // Устанавливаем стили листа
        $sheet->getColumnDimension("A")->setWidth($this->colWidth['260']);
        $sheet->getColumnDimension("B")->setWidth($this->colWidth['260']);
        $sheet->getColumnDimension("C")->setWidth($this->colWidth['200']);
        $sheet->getColumnDimension("D")->setWidth($this->colWidth['150']);
        $sheet->getColumnDimension("E")->setWidth($this->colWidth['200']);
        $sheet->getColumnDimension("F")->setWidth($this->colWidth['150']);
        $sheet->getColumnDimension("G")->setWidth($this->colWidth['150']);
        $sheet->getColumnDimension("H")->setWidth($this->colWidth['150']);
        $sheet->getColumnDimension("I")->setWidth($this->colWidth['150']);
        $sheet->getColumnDimension("J")->setWidth($this->colWidth['150']);
        $sheet->getColumnDimension("K")->setWidth($this->colWidth['150']);

        $hColumn = $sheet->getHighestColumn();
        $sheet->getStyle('A1:' . $hColumn . '1')->applyFromArray($this->style['header']);

        // Перенос по словам
        $hRow = $sheet->getHighestRow();
        // Phones
        $sheet->getStyle('C2:C' . $hRow)->getAlignment()->setWrapText(true);
        // Comments
        $sheet->getStyle('D2:D' . $hRow)->getAlignment()->setWrapText(true);

        $writer = new Xlsx($this->spreadsheet);
        $writer->setPreCalculateFormulas(false);


        $tempFile = tempnam(sys_get_temp_dir(), "contacts_");
        $writer->save($tempFile);

        // Чистим память
        $this->spreadsheet->disconnectWorksheets();
        unset($this->spreadsheet);

        return $tempFile;
    }

    /**
     * Генерация файла в формате csv
     *
     * @return false|string
     * @throws Exception
     */
    public function generateCsv()
    {

        $this->spreadsheet->createSheet();
        $this->spreadsheet->setActiveSheetIndex(0)->fromArray($this->data);

        $sheet = $this->spreadsheet->getActiveSheet();
        $sheet->setSelectedCell("A1");

        $writer = new Csv($this->spreadsheet);
        $writer->setPreCalculateFormulas(false);

        $tempFile = tempnam(sys_get_temp_dir(), "contacts_");
        $writer->save($tempFile);

        // Чистим память
        $this->spreadsheet->disconnectWorksheets();
        unset($this->spreadsheet);

        return $tempFile;
    }
}