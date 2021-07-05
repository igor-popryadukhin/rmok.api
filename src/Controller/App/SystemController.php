<?php

namespace Src\Controller\App;

use DateTime;
use Doctrine\ORM\EntityManagerInterface;
use Src\Classes\AbstractController;
use Src\DBAL\LogActionType;
use Src\Entity\Project;
use Src\Entity\StatsActivity;
use Src\Entity\UserGroup;
use Src\Exception\Http\NotFoundException;
use Src\Repository\StatsActivityRepository;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

/**
 * Class SystemController
 *
 * @package Src\Controller\App
 * @Route("/system")
 */
class SystemController extends AbstractController
{
    /**
     * @Route(
     *     path="/activity",
     *     methods={"PUT"}
     * )
     * @param Request                $request
     * @param EntityManagerInterface $entityManager
     *
     * @return Response
     * @throws NotFoundException
     */
    public function activity(
        Request $request,
        StatsActivityRepository $statsActivityRepository,
        EntityManagerInterface $entityManager
    ): Response
    {

        $stateActivity = null;
        if ($request->request->has("id")) {
            // Если есть ID мы намерены обновить запись
            $stateActivity = $statsActivityRepository->find((int)$request->get("id", 0));
            if (!$stateActivity instanceof StatsActivity) {
                throw new NotFoundException("Not found", "not_found");
            }
            $stateActivity->setEndActionAt(new DateTime());
            $entityManager->flush();

            return new Response("", Response::HTTP_NO_CONTENT);
        }

        $stateActivity = new StatsActivity();
        $stateActivity->setUser($this->getUser());
        $stateActivity->setOrganization($this->getUser()->getOrganization());

        if ($this->getUser()->getProject() instanceof Project) {
            $stateActivity->setProject($this->getUser()->getProject());
        }

        if ($this->getUser()->getGroup() instanceof UserGroup) {
            $stateActivity->setGroup($this->getUser()->getGroup());
        }

        $stateActivity->setType($request->get("type"));
        $stateActivity->setStartActionAt(new DateTime());

        $entityManager->persist($stateActivity);
        $entityManager->flush();

        $this->logInfo(LogActionType::SYSTEM_ACTIVITY, [
            "id" => $stateActivity->getId()
        ]);

        return $this->json([
            "id" => $stateActivity->getId()
        ], Response::HTTP_CREATED);
    }

}
