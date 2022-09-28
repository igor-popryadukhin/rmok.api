<?php

namespace App\Component\Autodialer\MessageHandler;

use App\Component\Autodialer\AMIOriginateEventHandler\AnswerAnswerHandler;
use App\Component\Autodialer\AMIOriginateEventHandler\AnswerMachineHandler;
use App\Component\Autodialer\AMIOriginateEventHandler\BusyHandler;
use App\Component\Autodialer\AMIOriginateEventHandler\CancelHandler;
use App\Component\Autodialer\AMIOriginateEventHandler\LostHandler;
use App\Component\Autodialer\AMIOriginateEventHandler\NoAnswerHandler;
use App\Component\Autodialer\DBAL\CallStateProgressType;
use App\Component\Autodialer\DBAL\DialStatusType;
use App\Component\Autodialer\Message\AMIOriginateEvent;
use App\Component\Autodialer\OriginateHandlerInterface;
use App\DBAL\ContactCallDirectionType;
use App\DBAL\ContactCallOriginatorType;
use App\DBAL\ContactHistoryType;
use App\Entity;
use App\Entity\AutodialerCall;
use App\Entity\AutodialerCallResultProcessingRule;
use App\Service\AutodialerCalculator;
use App\Service\SSEPublisherService;
use DateTime;
use Doctrine\ORM\EntityManagerInterface;
use Exception;
use Symfony\Component\Messenger\Exception\UnrecoverableMessageHandlingException;
use Symfony\Component\Messenger\Handler\MessageHandlerInterface;

/**
 * Обработчик результатов события "OriginateResponseEvent".
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class AMIOriginateEventHandler implements MessageHandlerInterface
{
    private OriginateHandlerInterface|null $originateHandler = null;

    /**
     * @param SSEPublisherService $SSEPublisherService
     */
    public function __construct(
        private EntityManagerInterface $entityManager,
        private AutodialerCalculator $autodialerCalculator
    ) {
        $this->originateHandler = new BusyHandler();
        $this->originateHandler
            ->setNext(new AnswerAnswerHandler())
            ->setNext(new CancelHandler())
            ->setNext(new LostHandler())
            ->setNext(new AnswerMachineHandler())
            ->setNext(new NoAnswerHandler());
    }

    /**
     * @return void
     *
     * @throws Exception
     */
    public function __invoke(AMIOriginateEvent $message)
    {
        $call = $this->entityManager->getRepository(AutodialerCall::class)
            ->find($message->get('call_id'));

        if (!$call instanceof AutodialerCall) {
            throw new UnrecoverableMessageHandlingException('Call not found');
        }

        $external = $message->get('external');
        $internal = $message->get('internal');

        if ($message->has('operator') && DialStatusType::ANSWER === $external && DialStatusType::ANSWER === $internal) {
            // Если оба абонента ответили.

            // Нахожу пользователя системы по логину.
            $user = $this->entityManager
                ->getRepository(Entity\User::class)
                ->findOneBy(['login' => $message->get('operator')]);

            // Нахожу оператора в автодозвоне.
            $operator = $this->entityManager
                ->getRepository(Entity\AutodialerOperator::class)
                ->findOneBy([
                    'autodialer' => $call->getAutodialer(),
                    'user' => $user,
                ]);

            // Увеличиваю количество звонков.
            $operator->setCallCount($operator->getCallCount() + 1);
            // Дата и время последнего вызова.
            $operator->setLastCallAt(new DateTime());

            // Назначаю ответственного
            $call->getContact()->setOwner($user);
        } else {
            $this->writeToHistory($message, $call);
        }

        // Параметры
        $repeatCallSettings = $call->getAutodialer()->getCallsProcessingrules();

        /** @var AutodialerCallResultProcessingRule $item */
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

        // Учёт совершённых вызовов.
        $call->getAutodialer()->setCallCount($call->getAutodialer()->getCallCount() + 1);
        $this->autodialerCalculator->calculate($call->getAutodialer());

        $call->setLastExternalStatus($message->get('external'));
        $call->setLastInternalStatus($message->get('internal'));
        $call->setDetectedMachine($message->get('detected_machine', false));
        $call->setIsCalling(false);
        $call->setLastCallAt(new DateTime());
        $call->getContact()->setLastCallAt(new DateTime());

        $callResult = new Entity\AutodialerCallResult($call);
        $callResult->setExternalStatus($message->get('external'));
        $callResult->setInternalStatus($message->get('internal'));
        $callResult->setDetectedMachine($message->get('detected_machine', false));

        $this->entityManager->persist($callResult);
        $this->entityManager->flush();
        $this->entityManager->clear();
    }

    /**
     * @param AutodialerCall $call
     *
     * @throws Exception
     */
    private function writeToHistory(AMIOriginateEvent $message, AutodialerCall $call): void
    {
        $contactHistory = new Entity\ContactHistory($call->getContact());
        $contactHistory->setType(ContactHistoryType::CALL);
        $contactHistory->setOriginator(ContactCallOriginatorType::LOCAL);
        $contactHistory->setCause(null);
        $contactHistory->setDirection(ContactCallDirectionType::OUTGOING);
        $contactHistory->setTarget($call->getContact()?->getContactDetailsDefault()?->getValue() ?? '');
        $contactHistory->setOwner(null);
        $contactHistory->setAutodialer($call->getAutodialer());

        if ($message->has('call_start_time') && $message->has('call_end_time')) {
            $contactHistory->setCallStartTime(new DateTime($message->get('call_start_time')));
            $contactHistory->setCallEndTime(new DateTime($message->get('call_end_time')));
        }

        $this->entityManager->persist($contactHistory);
    }
}
