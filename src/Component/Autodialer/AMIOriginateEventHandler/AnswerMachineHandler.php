<?php

namespace App\Component\Autodialer\AMIOriginateEventHandler;

use App\Component\Autodialer\AbstractOriginateHandler;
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
        Entity\AutodialerCall                     $call,
        Entity\AutodialerCallResultProcessingRule $settings,
        AMIOriginateEvent                         $message,
    ): void
    {
        if ($message->get("detected_machine", false) && $settings->getSystemStatusCode()->getCode() === "no_answer") {
            // Запланирую следующий вызов
            $call->setNextCallInAt(
                (new DateTime())
                    ->add(DateInterval::createFromDateString(sprintf("%d minutes", $settings->getInterval())))
            );
        }

        parent::handle($call, $settings, $message);
    }
}