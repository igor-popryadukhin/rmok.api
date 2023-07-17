<?php

namespace App\Component\CommandBus\Command\Autodialer;

use App\Component\CommandBus;
use App\Entity\Autodialer;
use App\Repository\AutodialerRepository;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\ConstraintViolationListInterface;

/**
 * Список параметров "автодозвона".
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class AutodialerGetList extends CommandBus\AbstractCommand implements CommandBus\CommandBusHandleInterface, CommandBus\CommandBusValidator
{
    /**
     * @param \App\Component\CommandBus\Input\InputInterface $input
     *
     * @return void
     *
     * @throws \App\Exception\Http\BadRequestException
     */
    public function validate(CommandBus\Input\InputInterface $input): ConstraintViolationListInterface
    {
        return $this->validator
            ->validate(
                $input->getParameters(),
                new Assert\Collection([
                    'fields' => [
                        'q' => [
                            new Assert\Optional([
                                new Assert\Type('string'),
                            ]),
                        ],
                        'offset' => [
                            new Assert\Optional([
                                new Assert\PositiveOrZero(),
                            ]),
                        ],
                        'count' => [
                            new Assert\Optional([
                                new Assert\Positive(),
                                new Assert\Length(['max' => 1000, 'min' => 1]),
                            ]),
                        ],
                    ],
                ])
            );
    }

    public function handle(CommandBus\Input\InputInterface $input, CommandBus\Output\OutputInterface $output)
    {
        /** @var AutodialerRepository $repository */
        $repository = $this->getRepository(Autodialer::class);
        $paginator = $repository->getAll();

        $output->write([
            'meta' => [
                'count' => $paginator->count(),
                'count_active' => $repository->count(['status' => 'process']),
            ],
            'data' => array_map(fn ($e) => $this->normalize($e), $paginator->getQuery()->getResult()),
        ]);
    }

    private function normalize(Autodialer $object): array
    {
        return [
            'id' => $object->getId(),
            'name' => $object->getName(),
            'status' => $object->getStatus(),
            'mode' => $object->getMode(),
            'contacts_count' => $object->getContactsCount(),
            'percentage_completed_calls' => $object->getCompletedCasesPercentage(),
        ];
    }
}
