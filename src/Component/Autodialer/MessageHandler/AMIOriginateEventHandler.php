<?php

namespace App\Component\Autodialer\MessageHandler;

use App\Component\Autodialer\AMIOriginateEventHandler\AnswerAnswerHandler;
use App\Component\Autodialer\AMIOriginateEventHandler\AnswerMachineHandler;
use App\Component\Autodialer\AMIOriginateEventHandler\BusyHandler;
use App\Component\Autodialer\AMIOriginateEventHandler\CancelHandler;
use App\Component\Autodialer\AMIOriginateEventHandler\LostHandler;
use App\Component\Autodialer\AMIOriginateEventHandler\NoAnswerHandler;
use App\Component\Autodialer\DBAL\CallStateProgressType;
use App\Component\Autodialer\Message\AMIOriginateEvent;
use App\Component\Autodialer\OriginateHandlerInterface;
use App\Entity as Entity;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Messenger\Handler\MessageHandlerInterface;

/**
 * Обработчик результатов события "OriginateResponseEvent"
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class AMIOriginateEventHandler implements MessageHandlerInterface
{
    private OriginateHandlerInterface|null $originateHandler = null;

    /**
     * @param \Doctrine\ORM\EntityManagerInterface $entityManager
     */
    public function __construct(
        private EntityManagerInterface $entityManager,
    )
    {
        $this->originateHandler = new BusyHandler();
        $this->originateHandler
            ->setNext(new AnswerAnswerHandler())
            ->setNext(new CancelHandler())
            ->setNext(new LostHandler())
            ->setNext(new AnswerMachineHandler())
            ->setNext(new NoAnswerHandler());
    }

    /**
     * @param \App\Component\Autodialer\Message\AMIOriginateEvent $message
     *
     * @return void
     * @throws \Exception
     */
    public function __invoke(AMIOriginateEvent $message)
    {
        // Поиск записи ранее совершенного вызова.
        $call = $this->findCallById($message->get("call_id"));

        if ($call instanceof Entity\AutodialerCall) {
            // Учёт совершённых вызовов.
            $call->getAutodialer()->setCallCount($call->getAutodialer()->getCallCount() + 1);

            // Параметры
            $repeatCallSettings = $call->getAutodialer()->getRepeatCallsSettings();

            /** @var \App\Entity\AutodialerRepeatCallSettings $item */
            foreach ($repeatCallSettings->getIterator() as $item) {
                $this->originateHandler->handle($call, $item, $message);
            }

            if ($call->getAttemptsLeft() < 1) {
                // Если попыток больше нет.
                // Это позволит завершить какую либо работу над этим вызовом.
                $call->setProgress(CallStateProgressType::COMPLETE);
                // Устанавливаю дату и время следующего вызова в null, больше не пригодятся.
                $call->setNextCallInAt(null);
            }

            $call->setIsCalling(false);

            $callResult = new Entity\AutodialerCallResult($call);

            $callResult->setExternalStatus($message->get("external"));
            $callResult->setInternalStatus($message->get("internal"));

            $this->entityManager->persist($callResult);
            $this->entityManager->flush();
        }
    }

    /**
     * Поиск параметров по их идентификаторам.
     *
     * @param int $id Идентификатор вызова.
     *
     * @return Entity\AutodialerCall|null
     */
    private function findCallById(int $id): ?Entity\AutodialerCall
    {
        return $this->entityManager->getRepository(Entity\AutodialerCall::class)->find($id);
    }
}