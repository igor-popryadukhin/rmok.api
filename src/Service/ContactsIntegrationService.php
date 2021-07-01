<?php


namespace Src\Service;

use Doctrine\ORM\EntityManagerInterface;
use Src\Entity\User;


/**
 * Class TimeZoneByPhone
 *
 * @package Src\Service
 */
class ContactsIntegrationService
{



    private EntityManagerInterface $entityManager;

    /**
     * ContactsIntegrationService constructor.
     */
    public function __construct(EntityManagerInterface $entityManager)
    {

        $this->entityManager = $entityManager;
    }


    /**
     * @param int $projectId
     * @return int $id
     */
    public function getNextOwner(int $projectId)
    {
        $bDate = (new \DateTime())->format('Y-m-d 00:00:00');
        $eDate = (new \DateTime())->format('Y-m-d 23:59:59');
        $date = getdate();
        $day = $date['wday'];
        $hour = (new \DateTime())->format('H');
        $day = ($day==0) ? 7 :$day;
        $conn = $this->entityManager->getConnection();

        $sql = 'SELECT u.id, ci.limit_contact,
        (SELECT COUNT(*) from contacts where owner_id = u.id and created_at BETWEEN :bdate AND :edate) as count
            FROM users u
            JOIN projects_to_users pu
            ON u.id = pu.user_id
            JOIN contacts_integrations ci
            ON u.id = ci.user_id
            WHERE pu.project_id = :pid            
            AND
            ci.active = 1     
            AND
            JSON_OVERLAPS(`schedule`, :cond )
            
            ';

        $stmt = $conn->executeQuery(
            $sql,
            [
                'cond' => '[{"day": '.$day.', "time": "'.$hour.':00"}]',
                'pid'  => $projectId,
                'bdate'=>$bDate,
                'edate'=>$eDate
            ]
        );
        $res = [];
        foreach ($stmt->fetchAll() as $item) {
            $res[$item['id']] = $item['limit_contact'] - $item['count'];
        }

        if (empty($res)){
            return null;
        }
        $arrayMax = array_keys($res, max($res));
        $id = $arrayMax[0];

        return $id;
    }

}