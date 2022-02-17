<?php

namespace App\Component\CommandBus\Command\Chat;

use Exception;
use App\Exception\Http as Http;
use App\Component\CommandBus as CommandBus;
use App\Entity as Entity;
use libphonenumber\PhoneNumberUtil;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

/**
 * Редактируем параметры для сессии
 *
 */
class ChatIntegrationEdit extends CommandBus\AbstractCommand
    implements
    CommandBus\CommandBusHandleInterface,
    CommandBus\CommandBusValidator
{
    /**
     * @param \App\Component\CommandBus\Input\InputInterface $input
     *
     * @return void
     * @throws \App\Exception\Http\BadRequestException
     */
    public function validate(CommandBus\Input\InputInterface $input)
    {
        $violations = $this->validator
            ->validate(
                $input->getParameters(),
                new Assert\Collection([
                    "fields" => [
                        "messengers_id" => [
                            new Assert\Required(),
                            new Assert\Positive()
                        ],
                        "phone" => [
                            new Assert\Type("string"),
                            new Assert\Callback([
                                "callback" => function ($object, ExecutionContextInterface $context) {
                                    if (!$this->ValidatePhoneNumber($object)) {
                                        $context
                                            ->buildViolation("Invalid number format")
                                            ->addViolation();
                                    }
                                }
                            ])
                        ],
                        "api_id" => [
                            new Assert\Optional([
                                new Assert\Type("string")
                            ])
                        ],
                        "api_hash" => [
                            new Assert\Optional([
                                new Assert\Type("string")
                            ])
                        ],
                        "limit_time" => [
                            new Assert\Optional([
                                new Assert\Positive()
                            ])
                        ],
                        "limit_send" => [
                            new Assert\Optional([
                                new Assert\Positive()
                            ])
                        ],
                        "limit_send_day" => [
                            new Assert\Optional([
                                new Assert\Positive()
                            ])
                        ],
                    ]
                ])
            );


        if (count($violations) > 0) {
            $this->throwBadRequest($violations);
        }
    }

    /**
     * @param \App\Component\CommandBus\Input\InputInterface   $input
     * @param \App\Component\CommandBus\Output\OutputInterface $output
     *
     * @return void
     * @throws \App\Exception\Http\ConflictException
     * @throws \App\Exception\Http\InternalServerError
     */
    public function handle(CommandBus\Input\InputInterface $input, CommandBus\Output\OutputInterface $output)
    {
        $messengerIntegration = $this
            ->getRepository(Entity\ChatMessengerIntegration::class)
            ->findOneBy([
                "messenger" => $input->getParameter("messengers_id")
            ]);

        if (!$messengerIntegration instanceof Entity\ChatMessengerIntegration) {
            throw new Http\InternalServerError("The messenger integration params is not available");
        }

        if ($input->hasParameter("phone")) {
            $messengerIntegration->setAccountPhone($input->getParameter("phone"));
        }

        if ($input->hasParameter("api_id")) {
            $messengerIntegration->setApiId($input->getParameter("api_id"));
        }

        if ($input->hasParameter("api_hash")) {
            $messengerIntegration->setApiHash($input->getParameter("api_hash"));
        }

        if ($input->hasParameter("limit_time")) {
            $messengerIntegration->setLimitTime($input->getParameter("limit_time"));
        }

        if ($input->hasParameter("limit_send")) {
            $messengerIntegration->setLimitSend($input->getParameter("limit_send"));
        }

        if ($input->hasParameter("limit_send_day")) {
            $messengerIntegration->setLimitSendDay($input->getParameter("limit_send_day"));
        }

        $this->getEntityManager()->flush();
    }

    /**
     * @param string $text
     * @param string $defaultRegion
     *
     * @return bool
     * @throws \libphonenumber\NumberParseException
     */
    private function ValidatePhoneNumber(string $text, $defaultRegion = "RU"): bool
    {
        $util = PhoneNumberUtil::getInstance();
        try {
            return $util->isValidNumber($util->parse($text, $defaultRegion));
        } catch (Exception $exception) {
            return false;
        }
    }
}
