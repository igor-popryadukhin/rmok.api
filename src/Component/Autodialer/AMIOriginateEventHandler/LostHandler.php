<?php

namespace App\Component\Autodialer\AMIOriginateEventHandler;

use App\Component\Autodialer\AbstractOriginateHandler;
use App\Component\Autodialer\DBAL\DialStatusType;
use App\Component\Autodialer\Message\AMIOriginateEvent;
use App\Component\Autodialer\OriginateHandler;
use App\Entity as Entity;
use DateInterval;
use DateTime;

/**
 * Обработчик ситуации когда внешний абонент ответил, а внутренний по каким то причинам нет.
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class LostHandler extends AbstractOriginateHandler implements OriginateHandler
{
    public function handle(
        Entity\AutodialerCall                     $call,
        Entity\AutodialerCallResultProcessingRule $settings,
        AMIOriginateEvent                         $message,
    ): void
    {
        $external = $message->get("external");
        $internal = $message->get("internal");

        if (
            $external === DialStatusType::ANSWER && // Внешний ответил
            $internal !== DialStatusType::ANSWER && // Внутренний нет
            $settings->getSystemStatusCode()->getCode() === "lost" // Правило потерянного
        ) {
            // Устанавливаю время следующего вызова.
            $dateTime = (new DateTime())
                ->add(DateInterval::createFromDateString(sprintf("%d minutes", $settings->getInterval())));

            // Запланирую следующий вызов
            $call->setNextCallInAt($dateTime);
        }

        parent::handle($call, $settings, $message);
    }
}