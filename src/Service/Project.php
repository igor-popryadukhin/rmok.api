<?php

namespace Src\Service;

use Doctrine\Common\Collections\ArrayCollection;
use Src\Entity as Entity;
use Src\Exception\Http\NotFoundException;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Serializer\Exception\ExceptionInterface;

/**
 *
 */
class Project extends AbstractService
{
    /**
     * Удаляет проект.
     *
     * @param Entity\Project $project
     *
     * @return void
     * @throws NotFoundException
     */
    public function delete(Entity\Project $project): void
    {
        $projectRepository = $this->getEntityManager()->getRepository(Entity\Project::class);

        $project = $projectRepository->find($project);

        if (!$project instanceof Entity\Project) {
            throw new NotFoundException("The project was not found.");
        }

        // Ставлю метку на удаление.
        $project->setDeleted(true);

        $this->getEntityManager()->flush();
    }


    /**
     * Получить участников проекта.
     *
     * @param int $id
     * @param     $offset
     * @param     $count
     *
     * @return ArrayCollection
     * @throws ExceptionInterface
     * @throws NotFoundException
     */
    public function getMembers(int $id, $offset, $count): ArrayCollection
    {
        $projectRepository =  $this->getEntityManager()->getRepository(Entity\Project::class);

        $project = $projectRepository->find($id);

        if (!$project instanceof Project) {
            throw new NotFoundException("The project was not found.");
        }

        return $project
            ->getMembers()
            ->slice($offset, $count);
    }
}