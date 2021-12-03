<?php

namespace Src\Component\CommandBus\Command\Autodialer;

use Src\Component\CommandBus as CommandBus;
use Src\DBAL\GenderType;
use Src\DBAL\AutodialerModeType;
use Src\Entity as Entity;
use Src\Exception\Http as Http;
use Src\Service\SSENotification;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Изменяет параметры "автодозвона"
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class AutodialerEdit extends CommandBus\AbstractCommand
    implements
    CommandBus\CommandBusHandleInterface,
    CommandBus\CommandBusValidator
{
    public function __construct(
        private SSENotification $SSENotification
    )
    {
    }

    /**
     * @param \Src\Component\CommandBus\Input\InputInterface $input
     *
     * @return void
     * @throws \Src\Exception\Http\BadRequestException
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
                        "call_back_in_minutes" => [
                            new Assert\Positive()
                        ],
                        "count_of_call_lines" => [
                            new Assert\Positive()
                        ],
                        "mode" => [
                            new Assert\Required(
                                new Assert\Choice([
                                "choices" => [AutodialerModeType::PREDICTIVE, AutodialerModeType::PROGRESSIVE],
                                "multiple" => false
                            ]))
                        ],
                    ]
                ])
            );


        if (count($violations) > 0) {
            $this->throwBadRequest($violations);
        }
    }

    /**
     * @param \Src\Component\CommandBus\Input\InputInterface   $input
     * @param \Src\Component\CommandBus\Output\OutputInterface $output
     *
     * @return void
     * @throws \Src\Exception\Http\ConflictException
     * @throws \Src\Exception\Http\InternalServerError
     * @throws \Src\Exception\Http\NotFoundException
     */
    public function handle(CommandBus\Input\InputInterface $input, CommandBus\Output\OutputInterface $output)
    {
        $autodialer = $this->getRepository(Entity\AutodialerParams::class)
            ->find($input->getParameter("id"));

        if (!$autodialer instanceof Entity\AutodialerParams) {
            throw new Http\NotFoundException("Params not found");
        }

        if ($input->hasParameter("call_back_in_minutes")) {
            $autodialer->setCallBackInMinutes($input->getParameter("call_back_in_minutes"));
        }

        if ($input->hasParameter("count_of_call_lines")) {
            $autodialer->setCountOfCallLines($input->getParameter("count_of_call_lines"));
        }

        if ($input->hasParameter("mode")) {
            $autodialer->setMode($input->getParameter("mode"));
        }

        $message = "Внёс изменения в параметры";
        switch ($this->getUser()->getGender()) {
            case GenderType::FEMALE: {
                $message = "Внесла изменения в параметры";
                break;
            }
            case GenderType::MALE: {
                $message = "Внёс изменения в параметры";
                break;
            }
        }

        $this->getEntityManager()
            ->persist(new Entity\AutodialerJournal($autodialer, $this->getUser(), $message));

        $this->SSENotification->emitAdministration("autodialer-journal-change", []);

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
            ->getRepository(Entity\AutodialerParams::class)
            ->findOneBy([
                "project" => $id
            ]) instanceof Entity\AutodialerParams;
    }
}
