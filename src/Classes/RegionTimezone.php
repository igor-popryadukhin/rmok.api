<?php


namespace Src\Classes;


/**
 * Class RegionTimezone
 *
 * @package Src\Classes
 */
class RegionTimezone
{

    const REGION_TIMEZONE_IATA = [
        "Абзелиловский район * Белорецкий район|Абзелиловский район * Белорецкий район" => "Asia/Yekaterinburg",
        "Алтайский край" => "Asia/Krasnoyarsk",
        "Амурская обл." => "Asia/Yakutsk",
        "Архангельская обл." => "Europe/Moscow",
        "Архангельская область * Ненецкий автономный округ" => "Europe/Moscow",
        "Архангельская область и Ненецкий автономный округ" => "Europe/Moscow",
        "Астраханская обл." => "Europe/Samara",
        "Белгородская обл." => "Europe/Moscow",
        "Брянская обл." => "Europe/Moscow",
        "Владимирская обл." => "Europe/Moscow",
        "Волгоградская обл." => "Europe/Volgograd",
        "Вологодская обл." => "Europe/Moscow",
        "Воронежская обл." => "Europe/Moscow",
        "г. Москва * Московская область" => "Europe/Moscow",
        "г. Москва и Московская область" => "Europe/Moscow",
        "г. Норильск|Красноярский край" => "Asia/Krasnoyarsk",
        "г. Псков|Псковская обл." => "Europe/Moscow",
        "г. Санкт-Петербург * Ленинградская область" => "Europe/Moscow",
        "г. Санкт-Петербург и Ленинградская область" => "Europe/Moscow",
        "г. Севастополь" => "Europe/Simferopol",
        "г. Сочи|Краснодарский край" => "Europe/Moscow",
        "Еврейская автономная обл." => "Asia/Vladivostok",
        "Забайкальский край" => "Asia/Yakutsk",
        "Ивановская обл." => "Europe/Moscow",
        "Иркутская обл." => "Asia/Irkutsk",
        "Кабардино-Балкарская Республика" => "Europe/Moscow",
        "Калининградская обл." => "Europe/Kaliningrad",
        "Калужская обл." => "Europe/Moscow",
        "Камчатский край" => "Asia/Kamchatka",
        "Карачаево-Черкесская Республика" => "Europe/Moscow",
        "Кемеровская обл." => "Asia/Novokuznetsk",
        "Кировская обл." => "Europe/Moscow",
        "Корякский округ|Камчатский край" => "Asia/Kamchatka",
        "Костромская обл." => "Europe/Moscow",
        "Краснодарский край" => "Europe/Moscow",
        "Красноярский край" => "Asia/Krasnoyarsk",
        "Курганская обл." => "Asia/Yekaterinburg",
        "Курская обл." => "Europe/Moscow",
        "Липецкая обл." => "Europe/Moscow",
        "Магаданская обл." => "Asia/Magadan",
        "Московская область * Москва|Московская область * Москва" => "Europe/Moscow",
        "Мурманская обл." => "Europe/Moscow",
        "Ненецкий АО" => "Europe/Moscow",
        "Нижегородская обл." => "Europe/Moscow",
        "Новгородская обл." => "Europe/Moscow",
        "Новосибирская обл." => "Asia/Krasnoyarsk",
        "Омская обл." => "Asia/Omsk",
        "Оренбургская обл." => "Asia/Yekaterinburg",
        "Орловская обл." => "Europe/Moscow",
        "Пензенская обл." => "Europe/Moscow",
        "Пермский край" => "Asia/Yekaterinburg",
        "Приморский край" => "Asia/Vladivostok",
        "Псковская обл." => "Europe/Moscow",
        "Республика Адыгея" => "Europe/Moscow",
        "Республика Алтай" => "Asia/Novokuznetsk",
        "Республика Башкортостан" => "Asia/Yekaterinburg",
        "Республика Бурятия" => "Asia/Irkutsk",
        "Республика Дагестан" => "Europe/Moscow",
        "Республика Ингушетия" => "Europe/Moscow",
        "Республика Кабардино-Балкарская" => "Europe/Moscow",
        "Республика Калмыкия" => "Europe/Moscow",
        "Республика Карачаево-Черкесская" => "Europe/Moscow",
        "Республика Карелия" => "Europe/Moscow",
        "Республика Коми" => "Europe/Moscow",
        "Республика Крым" => "Europe/Simferopol",
        "Республика Крым * г. Севастополь" => "Europe/Simferopol",
        "Республика Крым и г. Севастополь" => "Europe/Simferopol",
        "Республика Марий Эл" => "Europe/Moscow",
        "Республика Мордовия" => "Europe/Moscow",
        "Республика Саха /Якутия/" => "Asia/Yakutsk",
        "Республика Северная Осетия - Алания" => "Europe/Moscow",
        "Республика Татарстан" => "Europe/Moscow",
        "Республика Тыва" => "Asia/Krasnoyarsk",
        "Республика Удмуртская" => "Europe/Samara",
        "Республика Хакасия" => "Asia/Krasnoyarsk",
        "Республика Чеченская" => "Europe/Moscow",
        "Российская Федерация" => "Europe/Moscow",
        "Ростовская обл." => "Europe/Moscow",
        "Рязанская обл." => "Europe/Moscow",
        "Самарская обл." => "Europe/Samara",
        "Саратовская обл." => "Europe/Samara",
        "Свердловская обл." => "Asia/Yekaterinburg",
        "Сахалинская обл." => "Asia/Srednekolymsk",
        "Смоленская обл." => "Europe/Moscow",
        "Ставропольский край" => "Europe/Moscow",
        "Сургутский район * г. Сургут" => "Asia/Yekaterinburg",
        "Тамбовская обл." => "Europe/Moscow",
        "Тверская обл." => "Europe/Moscow",
        "Томская обл." => "Asia/Krasnoyarsk",
        "Тульская обл." => "Europe/Moscow",
        "Тюменская обл." => "Asia/Yekaterinburg",
        "Тюменская область" => "Asia/Yekaterinburg",
        "Удмуртская Республика" => "Europe/Samara",
        "Ульяновская обл." => "Europe/Samara",
        "Хабаровский край" => "Asia/Vladivostok",
        "Ханты - Мансийский - Югра АО" => "Asia/Yekaterinburg",
        "Ханты-Мансийский АО - Югра" => "Asia/Yekaterinburg",
        "Челябинская обл." => "Asia/Yekaterinburg",
        "Чеченская Республика" => "Europe/Moscow",
        "Чувашская Республика" => "Europe/Moscow",
        "Чувашская Республика - Чувашия" => "Europe/Moscow",
        "Чукотский АО" => "Asia/Anadyr",
        "Ямало-Ненецкий АО" => "Asia/Yekaterinburg",
        "Ярославская обл." => "Europe/Moscow",
    ];

    /**
     * Возвращаем таймзону в формате IATA
     *
     * @param mixed $key
     *
     * @return string
     */
    static function getIATA($key)
    {
        if (!is_null($key) && array_key_exists($key, self::REGION_TIMEZONE_IATA)) {
            return self::REGION_TIMEZONE_IATA[$key];
        } else {
            return "unknown timezone";
        }
    }

}