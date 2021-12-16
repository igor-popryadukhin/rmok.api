<?php


namespace App\Service;

use DateTime;
use Doctrine\DBAL\Exception;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Class ContactsIntegrationService
 *
 * @package App\Service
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
     *
     * @return int $id
     * @throws Exception
     */
    public function getNextOwner(int $projectId)
    {
        // Интеграция по Москве.
        date_default_timezone_set("Europe/Moscow");

        $bDate = (new DateTime())->format('Y-m-d 00:00:00');
        $eDate = (new DateTime())->format('Y-m-d 23:59:59');
        $date = getdate();
        $day = $date['wday'];
        $hour = (new DateTime())->format('H');
        $day = ($day==0) ? 7 :$day;
        $conn = $this->entityManager->getConnection();

        // TODO: Переписать на DQL
        $sql = 'SELECT u.id, ci.limit_contact,

        (SELECT COUNT(*) from contacts where owner_id = u.id and (created_at BETWEEN :bdate AND :edate)
            and project_id = pu.project_id and deleted_at IS NULL
            ) as count

            FROM users u
            JOIN projects_to_users pu
            ON u.id = pu.user_id
            JOIN contacts_integrations ci
            ON u.id = ci.user_id
            WHERE pu.project_id = :pid
            AND u.deleted_at IS NULL
            AND ci.project_id = :pid
            AND ci.deleted = 0
            AND ci.active = 1     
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

        if (empty($res) || max($res) <= 0){
            return null;
        }

        $arrayMax = array_keys($res, max($res));
        $id = $arrayMax[0];

        return $id;
    }

    /**
     * @param $profile
     * @param int $cross
     * @param int $half
     * @return string $tag
     */
    function getTags($profile,int $cross,int $half)
    {
        $date = (new DateTime())->format('d.m.y');
            if($cross =='1' && $half =='1'){
              $tag = $profile->getHalfCrossTag();
              $tag = $tag.'_'.$date;
            }elseif ($cross =='0' && $half =='1'){
                $tag = $profile->getHalfTag();
                $tag = $tag.'_'.$date;
            }elseif ($cross =='1' && $half =='0'){
                $tag = $profile->getCrossTag();
                $tag = $tag.'_'.$date;
            }elseif ($cross =='0' && $half =='0'){
                $tag = $profile->getMainTag();
                $tag = $tag.'_'.$date;
            }
            return $tag;
    }


}