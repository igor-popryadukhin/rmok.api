<?php

namespace App\Component\CommandBus\Command\Autodialer;

use App\Component\CommandBus as CommandBus;
use App\Component\CommandBus\Input\InputInterface;
use App\Entity as Entity;
use App\Exception\Http as Http;
use App\Message as Message;
use Doctrine\Common\Collections\Criteria;
use Symfony\Component\{HttpFoundation\Request, Messenger\MessageBusInterface, Validator\Constraints as Assert};

/**
 * Удаляет контакты из автодозвон
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class AutodialerDeleteContacts extends CommandBus\AbstractCommand
    implements
    CommandBus\CommandBusHandleInterface,
    CommandBus\CommandBusValidator
{
    /**
     * @param \App\Component\CommandBus\Input\InputInterface $input
     *
     * @throws \App\Exception\Http\BadRequestException
     */
    public function validate(InputInterface $input)
    {
        $violations = $this->validator
            ->validate(
                $input->getParameters(),
                new Assert\Collection([
                    "fields" => [
                        "autodialer_id" => [
                            new Assert\Positive()
                        ],
                        "ids" => [
                            new Assert\Required(),
                            new Assert\Type("array")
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
     * @throws \App\Exception\Http\NotFoundException
     */
    public function handle(CommandBus\Input\InputInterface $input, CommandBus\Output\OutputInterface $output)
    {
        $autodialer = $this->getRepository(Entity\Autodialer::class)
            ->find($input->getParameter("autodialer_id"));

        if (!$autodialer instanceof Entity\Autodialer) {
            throw new Http\NotFoundException("Autodialer not found");
        }

        $this->deleteCalls($input->getParameter("ids"));
    }

    /**
     * Функция удаляет записи по их идентификаторам при условии что, если нет связанных с ними записями.
     *
     * @param array $ids
     *
     * @return void
     * @throws \Doctrine\DBAL\Exception
     */
    private function deleteCalls (array $ids)
    {
        $in = join(",", $ids);
        $sql = "DELETE FROM autodialers_calls 
                WHERE id IN (
                SELECT temp.id FROM (
                   SELECT ac.id id 
                   FROM autodialers_calls ac 
                   LEFT JOIN autodialers_calls_results acr 
                   ON acr.call_id = ac.id 
                   WHERE acr.id IS NULL AND ac.id IN ($in)
                   ) 
                temp)
            ";

        $this->getEntityManager()
            ->getConnection()
            ->executeQuery($sql);
    }
}