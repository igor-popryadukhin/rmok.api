<?php

namespace Src\MessageHandler;

use Doctrine\ORM\EntityManagerInterface;

/**
 *
 */
trait DisableEntityListeners
{
    /**
     * @param \Doctrine\ORM\EntityManagerInterface $entityManager
     * @param string                               $entityClassName
     *
     * @return void
     * @throws \Doctrine\Persistence\Mapping\MappingException
     * @throws \ReflectionException
     */
    private function disableEntityListeners(EntityManagerInterface $entityManager, string $entityClassName)
    {
        // Очистить слушателей ContactHistory при передаче истории.
        $metadata = $entityManager->getMetadataFactory()->getMetadataFor($entityClassName);
        foreach ($metadata->entityListeners as $event => $listeners) {
            foreach ($listeners as $key => $listener) {
                unset($listeners[$key]);
            }
            $metadata->entityListeners[$event] = $listeners;
        }
    }
}