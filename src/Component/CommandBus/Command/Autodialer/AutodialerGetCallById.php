<?php

namespace App\Component\CommandBus\Command\Autodialer;

use App\Component\CommandBus as CommandBus;
use App\Entity as Entity;
use Symfony\Component\{Serializer\Normalizer\ObjectNormalizer, Validator\Constraints as Assert};

/**
 * Вызовы.
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class AutodialerGetCallById extends CommandBus\AbstractCommand
    implements
    CommandBus\CommandBusHandleInterface,
    CommandBus\CommandBusValidator
{
    public function __construct(private ObjectNormalizer $objectNormalizer)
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
                            new Assert\Required(),
                            new Assert\Positive()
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
     * @throws \Symfony\Component\Serializer\Exception\ExceptionInterface
     */
    public function handle(CommandBus\Input\InputInterface $input, CommandBus\Output\OutputInterface $output)
    {
        $call = $this->getRepository(Entity\AutodialerCall::class)
            ->find($input->getParameter("id"));
    }

//    /**
//     * @param \App\Entity\AutodialerCall $object
//     *
//     * @return array
//     * @throws \Symfony\Component\Serializer\Exception\ExceptionInterface
//     */
//    private function normalize(Entity\AutodialerCall $object): array
//    {
//        return $this->objectNormalizer->normalize(
//            $object,
//            null,
//            [
//                AbstractNormalizer::ATTRIBUTES => [
//                    "id",
//                    "number",
//                    "contact",
//                    "createdAt",
//                    "calledAt"
//                ],
//                AbstractNormalizer::CALLBACKS => [
//                    "createdAt" => [$this, "dateTimeToTimestamp"],
//                    "calledAt" => [$this, "dateTimeToTimestamp"]
//                ]
//            ]
//        );
//    }
//
//    /**
//     * @param \DateTime|null $inner
//     *
//     * @return int|null
//     */
//    public function dateTimeToTimestamp(?\DateTime $inner): ?int
//    {
//        if ($inner instanceof \DateTime) {
//            return $inner->getTimestamp();
//        }
//        return null;
//    }
}