<?php

namespace App\Component\CommandBus\Command\Autodialer;

use App\Component\CommandBus as CommandBus;
use App\DBAL\AutodialerModeType;
use App\Entity as Entity;
use App\Exception\Http as Http;
use App\Service\SSEPublisherService;
use HTMLPurifier;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Изменяет параметры "автодозвона".
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class AutodialerEdit extends CommandBus\AbstractCommand
    implements
    CommandBus\CommandBusHandleInterface,
    CommandBus\CommandBusValidator
{

    public function __construct(
        private SSEPublisherService $SSEPublisher,
        private HTMLPurifier $purifier
    )
    {
    }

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
                        "id" => [
                            new Assert\Positive()
                        ],
                        "pickup_timeout" => [
                            new Assert\Optional([
                                new Assert\Positive()
                            ])
                        ],
                        "max_calls_number" => [
                            new Assert\Optional([
                                new Assert\Positive()
                            ])
                        ],
                        "mode" => [
                            new Assert\Optional([
                                new Assert\Required(
                                    new Assert\Choice([
                                        "choices" => AutodialerModeType::toArray(),
                                        "multiple" => false
                                    ]))
                            ])
                        ],
                        "maximum_attempts" => [
                            new Assert\Optional([
                                new Assert\Positive()
                            ])
                        ],
                        "repeat_calls_settings" => [
                            new Assert\Optional()
                        ],
                        "queue_name" => [
                            new Assert\Optional()
                        ],
                        "scenario_id" => [
                            new Assert\Optional([
                                new Assert\Positive()
                            ])
                        ],
                        "description" => [
                            new Assert\Optional(),
                            new Assert\Length(["min" => 1, "max" => 500])
                        ]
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
     * @throws \App\Exception\Http\NotFoundException
     */
    public function handle(CommandBus\Input\InputInterface $input, CommandBus\Output\OutputInterface $output)
    {
        $autodialer = $this->getRepository(Entity\Autodialer::class)
            ->find($input->getParameter("id"));

        if (!$autodialer instanceof Entity\Autodialer) {
            throw new Http\NotFoundException("Params not found");
        }

        if ($input->hasParameter("pickup_timeout")) {
            $autodialer->setPickupTimeout($input->getParameter("pickup_timeout"));
        }

        if ($input->hasParameter("max_calls_number")) {
            $autodialer->setMaxCallsNumber($input->getParameter("max_calls_number"));
        }

        if ($input->hasParameter("maximum_attempts")) {
            $autodialer->setMaximumAttempts($input->getParameter("maximum_attempts"));
        }

        if ($input->hasParameter("mode")) {
            $autodialer->setMode($input->getParameter("mode"));
        }

        if ($input->hasParameter("queue_name")) {
            $autodialer->setQueueName($input->getParameter("queue_name"));
        }

        if ($input->hasParameter("scenario_id")) {

            $scenario = $this
                ->getRepository(Entity\Scenario::class)
                ->find($input->getParameter("scenario_id"));

            if (!$scenario instanceof Entity\Scenario) {
                throw new Http\InternalServerError("The scenario is not available");
            }

            $autodialer->setScenario($scenario);
        }

        if ($input->hasParameter("description")) {
            $autodialer->setDescription($this->purifier->purify($input->getParameter("description")));
        }

        if ($input->hasParameter("repeat_calls_settings")) {
            // Нахожу все связанные элементы...
            $callSettingsElements = $this->getEntityManager()->getRepository(Entity\AutodialerRepeatCallSettings::class)
                ->findBy([
                    "id" => array_map(fn($e) => $e["id"], $input->getParameter("repeat_calls_settings"))
                ]);

            foreach ($callSettingsElements as $element) {
                foreach ($input->getParameter("repeat_calls_settings") as $item) {
                    if ($element->getId() === (int)$item["id"]) {
                        $element->setAction($item["action"]);
                        $element->setAttempts($item["attempts"]);
                        $element->setInterval($item["interval"]);
                        break;
                    }
                }
            }
        }

        $this->getEntityManager()
            ->persist(
                new Entity\AutodialerJournal(
                    $autodialer,
                    $this->getUser(),
                    "Изменены параметры"
                )
            );

        $this->SSEPublisher->emitAdministration("autodialer-journal-change", []);

        $this->getEntityManager()->flush();
    }

    /**
     * @param int $id
     *
     * @return bool
     */
    public function exists(int $id): bool
    {
        return $this->getEntityManager()
            ->getRepository(Entity\Autodialer::class)
            ->findOneBy([
                "project" => $id
            ]) instanceof Entity\Autodialer;
    }
}
