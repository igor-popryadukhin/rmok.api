<?php

namespace App\Domain\Autodialer\Update;

use App\Entity;
use Doctrine\ORM\EntityManagerInterface;
use HTMLPurifier;
use Symfony\Component\HttpFoundation\Request;

final class Update
{
    public function __construct(
        private EntityManagerInterface $manager,
        private HTMLPurifier $purifier
    ) {
    }

    /**
     * @param \App\Entity\Autodialer $autodialer
     */
    public function update(Request $request, Entity\Autodialer $autodialer): void
    {
        if ($request->request->has('project_id')) {
            $project = $this->manager
                ->getRepository(Entity\Project::class)
                ->find($request->request->get('project_id'));

            if ($project instanceof Entity\Project) {
                $autodialer->setProject($project);
            }
        }

        if ($request->request->has('name')) {
            $autodialer->setName($request->request->get('name'));
        }

        if ($request->request->has('pickup_timeout')) {
            $autodialer->setPickupTimeout($request->request->get('pickup_timeout'));
        }

        if ($request->request->has('max_calls_number')) {
            $autodialer->setMaxCallsNumber($request->request->get('max_calls_number'));
        }

        if ($request->request->has('maximum_attempts')) {
            $autodialer->setMaximumAttempts($request->request->get('maximum_attempts'));
        }

        if ($request->request->has('mode')) {
            $autodialer->setMode($request->request->get('mode'));
        }

        if ($request->request->has('queue_name')) {
            $autodialer->setQueueName($request->request->get('queue_name'));
        }

        if ($request->request->has('description')) {
            $autodialer->setDescription($this->purifier->purify($request->request->get('description')));
        }

        if ($request->request->has('calls_processing_rules')) {
            // Нахожу все связанные элементы...
            $callSettingsElements = $this->manager->getRepository(Entity\AutodialerCallResultProcessingRule::class)
                ->findBy([
                    'id' => array_map(fn ($e) => $e['id'], $request->request->get('calls_processing_rules', [])),
                ]);

            foreach ($callSettingsElements as $element) {
                foreach ($request->request->get('calls_processing_rules') as $item) {
                    if ($element->getId() === (int) $item['id']) {
                        $element->setAction($item['action']);
                        $element->setAttempts($item['attempts']);
                        $element->setInterval($item['interval']);
                        break;
                    }
                }
            }
        }
    }
}
