<?php


namespace Src\Command;

use Doctrine\ORM\EntityManagerInterface;
use Exception;
use Src\Entity\PhoneNumbersPlan;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

class DownloadPhoneNumbersPlan extends Command
{

    /**
     * Ссылка на файлы с данными
     */
    const CSV_LINKS =
        'https://rossvyaz.gov.ru/upload/gallery/197/63197_0557549dc123aaab16396857172956d7e62b2ec5.csv';

    /**
     * Частота обновления номерной базы, 180 дней
     */
    const DB_UPDATE_FREQUENCY = 60 * 60 * 24 * 180;

    private EntityManagerInterface $entityManager;

    /**
     * DownloadPhoneNumbersPlan constructor.
     *
     * @param EntityManagerInterface $entityManager
     */
    public function __construct(EntityManagerInterface $entityManager)
    {
        parent::__construct();
        $this->entityManager = $entityManager;
    }

    protected function configure()
    {
        $this
            ->setName("phone_number_plan:download")
            ->setDescription("Загрузка/Обновление Базы номерных планов")
            ->setHelp("Эта команда позволит вам создать загрузить или обновить базы номерных планов");

    }

    /**
     * @param InputInterface  $input
     * @param OutputInterface $output
     *
     * @return int
     * @throws \Doctrine\DBAL\Exception
     * @throws Exception
     */
    protected function execute(InputInterface $input, OutputInterface $output): int
    {

        if ($this->isPhoneNumbersPlanUpdated()) {
            // Загружаем и парсим данные
            $parsed = $this->parse($this->downloadRegionsDatabase());

            // Чистим базу
            if ($parsed) {
                $this->truncatePhoneNumbersPlan();
            }

            // Размер пакета для вставки
            $batchSize = 40;
            $rowInsert = 0;
            try {
                foreach ($parsed as $key => $item) {

                    $numbersPlan = new PhoneNumbersPlan();
                    $numbersPlan->setZoneNumber($item["zoneNumber"]);
                    $numbersPlan->setPhoneNumberStart($item["phoneNumberStart"]);
                    $numbersPlan->setPhoneNumberEnd($item["phoneNumberEnd"]);
                    $numbersPlan->setOperatorName($item["operatorName"]);
                    $numbersPlan->setRegion($item["region"]);
                    $this->entityManager->persist($numbersPlan);

                    if (($key % $batchSize) === 0) {
                        $this->entityManager->flush();
                    }
                    $rowInsert++;
                }
                $this->entityManager->flush();

                $output->writeln([
                    "",
                    "  <info>База номерных планов успешно создана</info>",
                    "  <info>====================</info>",
                    sprintf("  <info>Всего добавлено объектов: %s</info>", $rowInsert),
                    "",
                ]);

            } catch (Exception $exception) {
                $output->writeln([
                    sprintf("  <error>Ошибка!</error>", $exception->getMessage()),
                ]);
            }
        } else {
            $output->writeln([
                "",
                "  <info>База номерных планов в актуальном состоянии</info>",
                "",
            ]);
        }
        return 0;
    }

    /**
     * Проверяем нужно ли обновлять базу
     *
     * @return bool|Exception
     */
    private function isPhoneNumbersPlanUpdated()
    {
        try {
            // Берем любую запись и смотрим дату создания
            $result = $this->entityManager->getRepository(PhoneNumbersPlan::class)->find(10);

            if ($result !== null) {
                return ($result->getCreatedAt()->getTimestamp() < (time() - self::DB_UPDATE_FREQUENCY));
            }
            return true;
        } catch (Exception $e) {
            return false;
        }
    }

    /**
     * Парсим данные
     *
     * @param        $csvString
     * @param string $delimiter
     *
     * @return array
     */
    private function parse($csvString, $delimiter = ';')
    {
        $result = [];
        $lines = explode("\n", $csvString);

        // Убираем названия колонок
        $lines = array_slice($lines, 1);

        foreach ($lines as $line) {
            $lineData = explode($delimiter, $line);
            $lineData = array_map('trim', $lineData);

            // Если нет региона пропускаем итерацию
            if (!isset($lineData[5])) {
                continue;
            }

            $result[] = [
                "zoneNumber" => $lineData[0],
                "phoneNumberStart" => $lineData[0] . $lineData[1],
                "phoneNumberEnd" => $lineData[0] . $lineData[2],
                "operatorName" => $lineData[4],
                "region" => $lineData[5]
            ];
        }
        return $result;
    }

    /**
     * Скачиваем данные
     *
     * @TODO Переделать на symfony http client
     * @return false|string
     * @throws Exception
     */
    private function downloadRegionsDatabase()
    {
        $arrContextOptions = [
            "ssl" => [
                "verify_peer" => false,
                "verify_peer_name" => false,
            ],
        ];

        set_time_limit(600);
        $response = file_get_contents(self::CSV_LINKS, false, stream_context_create($arrContextOptions));

        $status_line = $http_response_header[0];

        preg_match('{HTTP\/\S*\s(\d{3})}', $status_line, $match);

        $status = $match[1];

        if ($status !== "200") {
            throw new Exception("unexpected response status: {$status_line}\n" . $response);
        }

        return $response;
    }

    /**
     * Чистим базу
     *
     * @throws \Doctrine\DBAL\Exception
     */
    private function truncatePhoneNumbersPlan()
    {
        $connection = $this->entityManager->getConnection();
        $platform = $connection->getDatabasePlatform();
        $connection->executeStatement($platform->getTruncateTableSQL("phone_numbers_plan"));
    }
}