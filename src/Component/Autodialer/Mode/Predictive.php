<?php

namespace Src\Component\Autodialer\Mode;


use DateTime;
use PHPAMI\Action as Action;
use Src\Component\Autodialer\AbstractMode;
use Src\Component\Autodialer\AutodialerInterface;
use Src\Entity\AutodialerCall;
use Src\Entity\AutodialerParams;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class Predictive extends AbstractMode implements AutodialerInterface
{

    /**
     * @param \Symfony\Component\DependencyInjection\ContainerInterface $container
     *
     * @throws \Exception
     */
    public function __construct(private ContainerInterface $container)
    {
        parent::__construct($container);
    }

    /**
     * @param mixed $data
     *
     * @return void
     * @throws \PHPAMI\Client\PHPAMIClientException
     */
    public function execute(AutodialerParams $params): void
    {
        $call = $this->getNext($params);

        if (!$call instanceof AutodialerCall) {
            return;
        }

        /*
                                        ВАЖН!
        =================================================================================
            ПРЕЖДЕ ЧЕМ СОВЕРШАТЬ ВЫЗОВ, УБЕДИСЬ ЧТО ОП ДОСТУПЕН И ЕМУ ОЖНО ЗВОНИТЬ!!!!
        */

        if ($this->isDeviceAvailable($call->getContact()->getOwner()->getPbxConfig()->getLogin()) && $call->getContact()->getOwner()->getMode() == "incoming_autodialer") {

            // Формирую параметры ля совершения очередного вызова.
            $channel = sprintf("Local/%s@to-mts/n", $call->getNumber());
            $exten = sprintf("%s", $call->getContact()->getOwner()->getPbxConfig()->getLogin());
            $callerId = $exten;

            $originate = new Action\ActionMessage(
                Action: "Originate",
                Channel: $channel,
                Context: "to-operator",
                Exten: $exten,
                CallerID: $callerId,
                Priority: 1,
                Async: true
            );
            $originate->setActionID($call->getId());

            $response = $this->getAmiClient()->send($originate);

            $call->setCalledAt(new DateTime());

            $this->getDoctrine()->getManager()->flush();

            unset($originate);
            unset($response);
        }

        $this->getAmiClient()->process();
    }

    /**
     * Вернёт следующий объект для совершения вызова.
     *
     * @param \Src\Entity\AutodialerParams $params
     * @return \Src\Entity\AutodialerCall|null
     */
    private function getNext(AutodialerParams $params): ?AutodialerCall
    {
        return $this->getDoctrine()->getRepository(AutodialerCall::class)
            ->findOneBy([
                "params" => $params->getId(),
                "called_at" => null
            ]);
    }
}