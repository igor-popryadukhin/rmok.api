<?php

namespace App\Component\Autodialer\AMIOriginateEventHandler;

use App\Component\Autodialer\AbstractOriginateHandler;
use App\Component\Autodialer\DBAL\CallStateProgressType;
use App\Component\Autodialer\DBAL\DialStatusType;
use App\Component\Autodialer\Message\AMIOriginateEvent;
use App\Component\Autodialer\OriginateHandler;
use App\Entity as Entity;

/**
 * Обработчик ситуации когда внешний и внутренний абоненты ответили.
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class AnswerAnswerHandler extends AbstractOriginateHandler implements OriginateHandler
{
    public function handle(
        Entity\AutodialerCall                     $call,
        Entity\AutodialerCallResultProcessingRule $settings,
        AMIOriginateEvent                         $message,
    ): void
    {
        $external = $message->get("external");
        $internal = $message->get("internal");

        if ($external === DialStatusType::ANSWER && $internal === DialStatusType::ANSWER) {
            // Завершить какую либо работу с вызовом
            $call->setProgress(CallStateProgressType::COMPLETE);
            // Дата и время следующего вызова больше не нужны.
            $call->setNextCallInAt(null);
        }

        parent::handle($call, $settings, $message);
    }
}