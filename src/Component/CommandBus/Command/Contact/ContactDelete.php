<?php

namespace App\Component\CommandBus\Command\Contact;

use App\Classes\Helper;
use App\Component\CommandBus;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\ConstraintViolationListInterface;

class ContactDelete extends CommandBus\AbstractCommand implements CommandBus\CommandBusHandleInterface, CommandBus\CommandBusValidator, CommandBus\CommandBusBeforeHandle
{
    use MatchAgainst;

    private MessageBusInterface $messageBus;

    public function __construct(MessageBusInterface $messageBus)
    {
        $this->messageBus = $messageBus;
    }

    public function validate(CommandBus\Input\InputInterface $input): ConstraintViolationListInterface
    {
        return $this->validator
            ->validate(
                $input->getParameters(),
                new Assert\Collection([
                    'fields' => [
                        'ids' => [
                            new Assert\Optional(),
                        ],
                        'owner_id' => [
                            new Assert\Optional([
                                new Assert\Positive(),
                            ]),
                        ],
                        'project_id' => [
                            new Assert\Optional([
                                new Assert\Positive(),
                            ]),
                        ],
                        'user_group_id' => [
                            new Assert\Optional([
                                new Assert\Positive(),
                            ]),
                        ],
                        'q' => [
                            new Assert\Optional([
                                new Assert\Type(['string']),
                            ]),
                        ],
                        'task' => [
                            new Assert\Optional([
                                new Assert\Choice([
                                    'multiple' => false,
                                    'choices' => ['available', 'unavailable', 'overdue', 'not_overdue'],
                                ]),
                            ]),
                        ],
                        'calling' => [
                            new Assert\Optional([
                                new Assert\Choice([
                                    'choices' => ['yes', 'no'],
                                    'multiple' => false,
                                ]),
                            ]),
                        ],
                        'last_call_at' => [
                            new Assert\Optional([
                                new Assert\Type(['string']),
                            ]),
                        ],
                        'contact_created_at' => [
                            new Assert\Optional([
                                new Assert\Type(['string']),
                            ]),
                        ],
                        'tag_ids' => [
                            new Assert\Optional([
                                new Assert\Type('array'),
                            ]),
                        ],
                        'status_ids' => [
                            new Assert\Optional([
                                new Assert\Type(['array']),
                            ]),
                        ],
                        'utc_offset' => [
                            new Assert\Optional([
                                new Assert\Range([
                                    'min' => -12,
                                    'max' => 12,
                                ]),
                            ]),
                        ],
                    ],
                ])
            );
    }

    public function beforeHandle(CommandBus\Input\InputInterface $input): void
    {
        if ($input->hasParameter('q')) {
            if (preg_match('/^[0-9+]+/s', $input->getParameter('q'))) {
                // Если номер телефона
                $input->setParameter('q_by_phone', $input->getParameter('q'));
                $input->removeParameter('q');
            } else {
                $input->setParameter('q', $this->maEq($input->getParameter('q')));
            }
        }

        if ($input->hasParameter('contact_created_at')) {
            $input->setParameter('contact_created_at', Helper::unixtimeToDatePeriod($input->getParameter('contact_created_at')));
        }

        if ($input->hasParameter('calling')) {
            switch ($input->getParameter('calling')) {
                case 'yes':
                    $input->setParameter('calling', true);
                    break;
                case 'no':
                    $input->setParameter('calling', false);
            }
        }
    }

    public function handle(CommandBus\Input\InputInterface $input, CommandBus\Output\OutputInterface $output)
    {
        // TODO: Fix
        $message = new DeleteContacts(
            $input->getParameters(),
            $this->getUser()->getId(),
        );

        $this->messageBus->dispatch($message);
    }
}
