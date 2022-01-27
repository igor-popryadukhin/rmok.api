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
 * Обработчик ситуации когда внешний абонент не отвечает.
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class NoAnswerHandler extends AbstractOriginateHandler implements OriginateHandler
{
    public function handle(
        Entity\AutodialerCall                     $call,
        Entity\AutodialerCallResultProcessingRule $settings,
        AMIOriginateEvent                         $message,
    ): void
    {
        $external = $message->get("external");

        if ($external == DialStatusType::NOANSWER && $settings->getSystemStatusCode()->getCode() === "no_answer") {
            // Устанавливаю время следующего вызова.
            $dateTime = (new DateTime())
                ->add(DateInterval::createFromDateString(sprintf("%d minutes", $settings->getInterval())));

            // Запланирую следующий вызов
            $call->setNextCallInAt($dateTime);
        }

        parent::handle($call, $settings, $message);
    }
}