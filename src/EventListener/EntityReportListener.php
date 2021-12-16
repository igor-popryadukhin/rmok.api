<?php


namespace App\EventListener;

use App\Entity as Entity;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpKernel\KernelInterface;

/**
 *
 * Class EntityReportListener
 *
 * @package App\Listeners
 */
class EntityReportListener
{
    private KernelInterface $kernel;

    /**
     * EntityTaskListener constructor.
     *
     * @param \Symfony\Component\HttpKernel\KernelInterface $kernel
     */
    public function __construct(KernelInterface $kernel)
    {
        $this->kernel = $kernel;
    }

    /**
     * @param \App\Entity\Report $entity
     */
    public function postRemove(Entity\Report $entity)
    {
        $ownerId = $entity->getOwner()->getId();

        $pFileName = sprintf("%s/data/reports/%d/%s",
            $this->kernel->getProjectDir(),
            $ownerId,
            $entity->getFileName()
        );

        $filesystem = new Filesystem();
        if ($filesystem->exists($pFileName)) {
            $filesystem->remove($pFileName);
        }
    }
}