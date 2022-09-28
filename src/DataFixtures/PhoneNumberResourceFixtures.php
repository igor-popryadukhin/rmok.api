<?php

namespace App\DataFixtures;

use App\Entity\PhoneNumberResource;
use App\Entity\TimeZone;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;
use Exception;
use Symfony\Component\HttpKernel\KernelInterface;

/**
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class PhoneNumberResourceFixtures extends Fixture implements DependentFixtureInterface
{
    public const REGION_TIMEZONE_MAP = [
        'Абзелиловский район * Белорецкий район|Абзелиловский район * Белорецкий район' => 'Asia/Yekaterinburg',
        'р-ны Абзелиловский и Белорецкий|Абзелиловский район * Белорецкий район' => 'Asia/Yekaterinburg',
        'Алтайский край' => 'Asia/Krasnoyarsk',
        'Амурская обл.' => 'Asia/Yakutsk',
        'Архангельская обл.' => 'Europe/Moscow',
        'Архангельская область * Ненецкий автономный округ' => 'Europe/Moscow',
        'Архангельская область и Ненецкий автономный округ' => 'Europe/Moscow',
        'Астраханская обл.' => 'Europe/Samara',
        'Белгородская обл.' => 'Europe/Moscow',
        'Брянская обл.' => 'Europe/Moscow',
        'Владимирская обл.' => 'Europe/Moscow',
        'Волгоградская обл.' => 'Europe/Volgograd',
        'Вологодская обл.' => 'Europe/Moscow',
        'Воронежская обл.' => 'Europe/Moscow',
        'г. Москва * Московская область' => 'Europe/Moscow',
        'г. Москва и Московская область' => 'Europe/Moscow',
        'г. Норильск|Красноярский край' => 'Asia/Krasnoyarsk',
        'г. Псков|Псковская обл.' => 'Europe/Moscow',
        'г. Санкт-Петербург * Ленинградская область' => 'Europe/Moscow',
        'г. Санкт-Петербург и Ленинградская область' => 'Europe/Moscow',
        'г. Севастополь' => 'Europe/Simferopol',
        'г. Сочи|Краснодарский край' => 'Europe/Moscow',
        'Еврейская автономная обл.' => 'Asia/Vladivostok',
        'Забайкальский край' => 'Asia/Yakutsk',
        'Ивановская обл.' => 'Europe/Moscow',
        'Иркутская обл.' => 'Asia/Irkutsk',
        'Кабардино-Балкарская Республика' => 'Europe/Moscow',
        'Калининградская обл.' => 'Europe/Kaliningrad',
        'Калужская обл.' => 'Europe/Moscow',
        'Камчатский край' => 'Asia/Kamchatka',
        'Карачаево-Черкесская Республика' => 'Europe/Moscow',
        'Кемеровская обл.' => 'Asia/Novokuznetsk',
        'Кировская обл.' => 'Europe/Moscow',
        'Корякский округ|Камчатский край' => 'Asia/Kamchatka',
        'Костромская обл.' => 'Europe/Moscow',
        'Краснодарский край' => 'Europe/Moscow',
        'Красноярский край' => 'Asia/Krasnoyarsk',
        'Курганская обл.' => 'Asia/Yekaterinburg',
        'Курская обл.' => 'Europe/Moscow',
        'Липецкая обл.' => 'Europe/Moscow',
        'Магаданская обл.' => 'Asia/Magadan',
        'Московская область * Москва|Московская область * Москва' => 'Europe/Moscow',
        'Мурманская обл.' => 'Europe/Moscow',
        'Ненецкий АО' => 'Europe/Moscow',
        'Нижегородская обл.' => 'Europe/Moscow',
        'Новгородская обл.' => 'Europe/Moscow',
        'Новосибирская обл.' => 'Asia/Krasnoyarsk',
        'Омская обл.' => 'Asia/Omsk',
        'Оренбургская обл.' => 'Asia/Yekaterinburg',
        'Орловская обл.' => 'Europe/Moscow',
        'Пензенская обл.' => 'Europe/Moscow',
        'Пермский край' => 'Asia/Yekaterinburg',
        'Приморский край' => 'Asia/Vladivostok',
        'Псковская обл.' => 'Europe/Moscow',
        'Республика Адыгея' => 'Europe/Moscow',
        'Республика Алтай' => 'Asia/Novokuznetsk',
        'Республика Башкортостан' => 'Asia/Yekaterinburg',
        'Республика Бурятия' => 'Asia/Irkutsk',
        'Республика Дагестан' => 'Europe/Moscow',
        'Республика Ингушетия' => 'Europe/Moscow',
        'Республика Кабардино-Балкарская' => 'Europe/Moscow',
        'Республика Калмыкия' => 'Europe/Moscow',
        'Республика Карачаево-Черкесская' => 'Europe/Moscow',
        'Республика Карелия' => 'Europe/Moscow',
        'Республика Коми' => 'Europe/Moscow',
        'Республика Крым' => 'Europe/Simferopol',
        'Республика Крым * г. Севастополь' => 'Europe/Simferopol',
        'Республика Крым и г. Севастополь' => 'Europe/Simferopol',
        'Республика Марий Эл' => 'Europe/Moscow',
        'Республика Мордовия' => 'Europe/Moscow',
        'Республика Саха /Якутия/' => 'Asia/Yakutsk',
        'Республика Северная Осетия - Алания' => 'Europe/Moscow',
        'Республика Татарстан' => 'Europe/Moscow',
        'Республика Тыва' => 'Asia/Krasnoyarsk',
        'Республика Удмуртская' => 'Europe/Samara',
        'Республика Хакасия' => 'Asia/Krasnoyarsk',
        'Республика Чеченская' => 'Europe/Moscow',
        'Российская Федерация' => 'Europe/Moscow',
        'Ростовская обл.' => 'Europe/Moscow',
        'Рязанская обл.' => 'Europe/Moscow',
        'Самарская обл.' => 'Europe/Samara',
        'Саратовская обл.' => 'Europe/Samara',
        'Свердловская обл.' => 'Asia/Yekaterinburg',
        'Сахалинская обл.' => 'Asia/Srednekolymsk',
        'Смоленская обл.' => 'Europe/Moscow',
        'Ставропольский край' => 'Europe/Moscow',
        'Сургутский район * г. Сургут' => 'Asia/Yekaterinburg',
        'Тамбовская обл.' => 'Europe/Moscow',
        'Тверская обл.' => 'Europe/Moscow',
        'Томская обл.' => 'Asia/Krasnoyarsk',
        'Тульская обл.' => 'Europe/Moscow',
        'Тюменская обл.' => 'Asia/Yekaterinburg',
        'Тюменская область' => 'Asia/Yekaterinburg',
        'Удмуртская Республика' => 'Europe/Samara',
        'Ульяновская обл.' => 'Europe/Samara',
        'Хабаровский край' => 'Asia/Vladivostok',
        'Ханты - Мансийский - Югра АО' => 'Asia/Yekaterinburg',
        'Ханты-Мансийский АО - Югра' => 'Asia/Yekaterinburg',
        'Челябинская обл.' => 'Asia/Yekaterinburg',
        'Чеченская Республика' => 'Europe/Moscow',
        'Чувашская Республика' => 'Europe/Moscow',
        'Чувашская Республика - Чувашия' => 'Europe/Moscow',
        'Чукотский АО' => 'Asia/Anadyr',
        'Ямало-Ненецкий АО' => 'Asia/Yekaterinburg',
        'Ярославская обл.' => 'Europe/Moscow',
    ];
    private string $project_dir;

    public function __construct(KernelInterface $kernel)
    {
        $this->project_dir = $kernel->getProjectDir();
    }

    public function load(ObjectManager $manager)
    {
        $phoneNumberResourceCsvItems = $this->parse(file_get_contents($this->project_dir.'/static/phone-number-resource.csv'));

        $batch = 500;
        $i = 0;
        $phoneNumberResourceItems = [];
        foreach ($phoneNumberResourceCsvItems as $item) {
            $phoneNumberResource = new PhoneNumberResource(
                zone_number: intval($item['zone_number']),
                phone_number_start: intval($item['phone_number_start']),
                phone_number_end: intval($item['phone_number_end']),
                operator_name: $item['operator_name'],
                region: $item['region'],
                timezone: $this->getTimeZone($item['region'])
            );
            $phoneNumberResourceItems[] = $phoneNumberResource;
            $manager->persist($phoneNumberResource);

            ++$i;
            if (($i % $batch) === 0) {
                $manager->flush();

                foreach ($phoneNumberResourceItems as $key => $numberResourceItem) {
                    unset($phoneNumberResourceItems[$key]);
                }
            }
        }

        $manager->flush();
    }

    /**
     * @return string[]
     */
    public function getDependencies(): array
    {
        return [
            TimeZonesFixtures::class,
        ];
    }

    /**
     * @throws Exception
     */
    private function getTimeZone(string $region): TimeZone
    {
        if (!isset(self::REGION_TIMEZONE_MAP[$region])) {
            throw new Exception('Failed to map region to time zone!');
        }
        $tz = $this->getReference(self::REGION_TIMEZONE_MAP[$region]);

        if (!$tz instanceof TimeZone) {
            throw new Exception('Reference to TimeZone class instance not found!');
        }

        return $tz;
    }

    private function parse(string $csvString, string $delimiter = ';'): array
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
                'zone_number' => $lineData[0],
                'phone_number_start' => $lineData[0].$lineData[1],
                'phone_number_end' => $lineData[0].$lineData[2],
                'operator_name' => $lineData[4],
                'region' => $lineData[5],
            ];
        }

        return $result;
    }
}
