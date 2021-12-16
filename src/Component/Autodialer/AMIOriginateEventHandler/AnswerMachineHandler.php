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
 * Обработчик ситуации когда у внешнего абонента был обнаружен автоответчик.
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class AnswerMachineHandler extends AbstractOriginateHandler implements OriginateHandler
{
    public function handle(
        Entity\AutodialerCall               $call,
        Entity\AutodialerRepeatCallSettings $settings,
        AMIOriginateEvent                   $message,
    ): void
    {
        $external = $message->get("external");

        if ($external === DialStatusType::ANSWER_MACHINE && $settings->getSystemStatusCode()->getCode() === "no_answer") {
            // Устанавливаю время следующего вызова.
            $dateTime = (new DateTime())
                ->add(DateInterval::createFromDateString(sprintf("%d minutes", $settings->getInterval())));

            // Запланирую следующий вызов
            $call->setNextCallInAt($dateTime);
        }

        parent::handle($call, $settings, $message);
    }
}