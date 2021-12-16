<?php

namespace App\Component\CommandBus\Command\Autodialer;

use App\Component\CommandBus as CommandBus;
use App\Entity as Entity;
use JetBrains\PhpStorm\ArrayShape;
use Psr\Cache\CacheItemInterface;
use Symfony\Contracts\Cache\CacheInterface;

/**
 * Возвращает системне статусы автодозвона.
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class AutodialerGetSystemStatuses extends CommandBus\AbstractCommand
    implements
    CommandBus\CommandBusHandleInterface
{
    public function __construct(
        private CacheInterface  $appCache
    )
    {}

    /**
     * @param \App\Component\CommandBus\Input\InputInterface   $input
     * @param \App\Component\CommandBus\Output\OutputInterface $output
     *
     * @return void
     * @throws \Symfony\Component\Serializer\Exception\ExceptionInterface
     */
    public function handle(CommandBus\Input\InputInterface $input, CommandBus\Output\OutputInterface $output)
    {
        $output->write($this->appCache->get("autodialer-system-statuses", function (CacheItemInterface $item) {
            $item->expiresAfter(3600);
            $statuses = $this->getRepository(Entity\AutodialerSystemStatus::class)->findAll();

            $statusesNormalized = [];
            foreach ($statuses as $item) {
                $statusesNormalized[] = $this->normalize($item);
            }

            return $statusesNormalized;
        }));
    }

    /**
     * @param \App\Entity\AutodialerSystemStatus $status
     *
     * @return array
     */
    #[ArrayShape(["code" => "string", "name" => "string"])]
    private function normalize(Entity\AutodialerSystemStatus $status): array
    {
        return [
            "code" => $status->getCode(),
            "name" => $status->getName()
        ];
    }
}