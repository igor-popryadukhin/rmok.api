<?php


namespace Src\Classes;

use nomelodic\NCL\lib\NCL;
use nomelodic\NCL\NCLNameCaseRu;

/**
 * Класс помощник, позволяет определить фамилию, имя, отчества из набора слов
 * и вывести в нужном формате
 * Документация: http://namecaselib.com/ru/book/
 *
 * Class FIOAnalyzer
 *
 * @package Src\Classes
 */
class FIOAnalyzerHelper
{

    /**
     * @var NCLNameCaseRu
     */
    private NCLNameCaseRu $NCLNameCaseRu;

    /**
     * FIOAnalyzer constructor.
     */
    public function __construct()
    {
        $this->NCLNameCaseRu = new NCLNameCaseRu();
    }

    /**
     * @param string|null $fullName
     * @param bool        $uppercase
     *
     * @return array|string[]
     */
    public function fioNormalizer(string $fullName = null, bool $uppercase = true): array
    {
        $fioNormal = [
            "last_name" => "",
            "first_name" => "",
            "middle_name" => ""
        ];

        if ($fullName) {
            // Чистим строку от всех символов кроме букв и пробела
            $fullName = preg_replace('/[^а-яА-ЯёЁa-zA-Z ]/u', '', $fullName);

            if ($uppercase) {
                $fullName = mb_strtoupper($fullName);
            }

            // Склоняем слово любыми методами
            $this->NCLNameCaseRu->fullReset()->q($fullName);

            $fullName = $this->NCLNameCaseRu->getWordsArray();

            $fioNormal = [];

            // S – фамилия F – отчество N – имя
            foreach ($fullName as $item) {
                if ($item->getNamePart() === "S" && $item->getNameCase(NCL::$IMENITLN)) {
                    $fioNormal["last_name"] = $item->getNameCase(NCL::$IMENITLN);
                }

                if ($item->getNamePart() === "N" && $item->getNameCase(NCL::$IMENITLN)) {
                    $fioNormal["first_name"] = $item->getNameCase(NCL::$IMENITLN);
                }

                if ($item->getNamePart() === "F" && $item->getNameCase(NCL::$IMENITLN)) {
                    $fioNormal["middle_name"] = $item->getNameCase(NCL::$IMENITLN);
                }
            }

            // Если не смогли исправить ФИО то возвращаем пустую строку
            $fioNormal = [
                "last_name" => $fioNormal["last_name"] ?? "",
                "first_name" => $fioNormal["first_name"] ?? "",
                "middle_name" => $fioNormal["middle_name"] ?? ""
            ];
        }

        return $fioNormal;
    }
}