<?php

namespace App\Component\CommandBus\Command\Chat;

use App\Component\CommandBus;
use App\Entity;
use App\Exception\Http;
use Exception;
use libphonenumber\PhoneNumberUtil;
use Symfony\Component\String\ByteString;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\ConstraintViolationListInterface;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

/**
 * Задаем параметры для сессий.
 */
class ChatIntegrationCreate extends CommandBus\AbstractCommand implements CommandBus\CommandBusHandleInterface, CommandBus\CommandBusValidator
{
    public function validate(CommandBus\Input\InputInterface $input): ConstraintViolationListInterface
    {
        return $this->validator
            ->validate(
                $input->getParameters(),
                new Assert\Collection([
                    'fields' => [
                        'messengers_id' => [
                            new Assert\Required(),
                            new Assert\Positive(),
                        ],
                        'phone' => [
                            new Assert\Required(),
                            new Assert\Type('string'),
                            new Assert\Callback([
                                'callback' => function ($object, ExecutionContextInterface $context) {
                                    if (!$this->ValidatePhoneNumber($object)) {
                                        $context
                                            ->buildViolation('Invalid number format')
                                            ->addViolation();
                                    }
                                },
                            ]),
                        ],
                        'api_id' => [
                            new Assert\Optional([
                                new Assert\Type('string'),
                            ]),
                        ],
                        'api_hash' => [
                            new Assert\Optional([
                                new Assert\Type('string'),
                            ]),
                        ],
                        'limit_time' => [
                            new Assert\Optional([
                                new Assert\Positive(),
                            ]),
                        ],
                        'limit_send' => [
                            new Assert\Optional([
                                new Assert\Positive(),
                            ]),
                        ],
                        'limit_send_day' => [
                            new Assert\Optional([
                                new Assert\Positive(),
                            ]),
                        ],
                    ],
                ])
            );
    }

    public function handle(CommandBus\Input\InputInterface $input, CommandBus\Output\OutputInterface $output)
    {
        $messenger = $this
            ->getRepository(Entity\ChatMessenger::class)
            ->find($input->getParameter('messengers_id'));

        if (!$messenger instanceof Entity\ChatMessenger) {
            throw new Http\InternalServerError('The messenger is not available');
        }

        $messengerIntegration = new Entity\ChatMessengerIntegration($messenger);

        // Телефон владельца АПИ
        $messengerIntegration->setAccountPhone($input->getParameter('phone'));

        $messengerIntegration->setApiId($input->getParameter('api_id'));
        $messengerIntegration->setApiHash($input->getParameter('api_hash'));
        $messengerIntegration->setLimitTime($input->getParameter('limit_time'));
        $messengerIntegration->setLimitSend($input->getParameter('limit_send'));
        $messengerIntegration->setLimitSendDay($input->getParameter('limit_send_day'));

        // Генерируем случайное имя сессии API
        $messengerIntegration->setSessionName(ByteString::fromRandom(8)->toString());

        $this->getEntityManager()->persist($messengerIntegration);
        $this->getEntityManager()->flush();

        $output->write([
            'id' => $messengerIntegration->getId(),
        ]);
    }

    /**
     * @param string $defaultRegion
     *
     * @throws \libphonenumber\NumberParseException
     */
    private function ValidatePhoneNumber(string $text, $defaultRegion = 'RU'): bool
    {
        $util = PhoneNumberUtil::getInstance();
        try {
            return $util->isValidNumber($util->parse($text, $defaultRegion));
        } catch (Exception $exception) {
            return false;
        }
    }
}
