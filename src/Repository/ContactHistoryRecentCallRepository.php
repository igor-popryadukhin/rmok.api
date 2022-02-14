<?php

namespace App\Repository;

use App\Entity\Contact;
use App\Entity\ContactHistoryRecentCall;
use App\Entity\UserGroup;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @method ContactHistoryRecentCall|null find($id, $lockMode = null, $lockVersion = null)
 * @method ContactHistoryRecentCall|null findOneBy(array $criteria, array $orderBy = null)
 * @method ContactHistoryRecentCall[]    findAll()
 * @method ContactHistoryRecentCall[]    findBy(array $criteria, array $orderBy = null, $limit = null, $offset = null)
 */
class ContactHistoryRecentCallRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, ContactHistoryRecentCall::class);
    }

    /**
     * @param \DatePeriod $period
     * @param int         $project_id
     * @param int         $owner_id
     * @param int         $user_group_id
     * @param int         $offset
     * @param int         $count
     * @param array       $status_ids
     * @param array       $tag_ids
     * @param array       $order_by
     *
     * @return \Doctrine\ORM\Tools\Pagination\Paginator
     */
    public function fetch(
        \DatePeriod $period,
        int         $project_id = 0,
        int         $owner_id = 0,
        int         $user_group_id = 0,
        int         $offset = 0,
        int         $count = 100,
        array       $status_ids = [],
        array       $tag_ids = [],
        array       $order_by = []
    ): Paginator
    {
        $qb = $this->createQueryBuilder("src")
            ->select("src.id as id")
            ->addSelect("src.comment")
            ->addSelect("src.audio_record_id")
            ->addSelect("src.call_start_time")
            ->addSelect("src.call_end_time")
            ->addSelect("src.session_start_time")
            ->addSelect("src.session_end_time")
            ->addSelect("TIMEDIFF(src.call_end_time, src.call_start_time) as call_duration")
            ->addSelect("TIMEDIFF(src.session_end_time, src.session_start_time) as session_duration")
            ->addSelect("src.created_at");

        $qb = $qb->leftJoin("src.project", "project")
            ->addSelect("project.id as project_id")
            ->addSelect("project.name as project_name")
            ->addSelect("project.created_at as project_created_at");

        $qb = $qb->leftJoin("src.owner", "owner")
            ->addSelect("owner.id as owner_id")
            ->addSelect("TRIM(CONCAT_WS(' ', owner.last_name, owner.first_name, owner.middle_name)) as owner_full_name");

        $qb = $qb->leftJoin("src.contact", "contact")
            ->addSelect("contact.id as contact_id")
            ->addSelect("TRIM(CONCAT_WS(' ', contact.last_name, contact.first_name, contact.middle_name)) as contact_full_name");

        $qb = $qb->leftJoin("src.status", "status")
            ->addSelect("status.id as status_id")
            ->addSelect("status.name as status_name");

        $qb = $qb->leftJoin("status.group", "status_group")
            ->addSelect("status_group.color as status_color");

        $qb = $qb->andWhere($qb->expr()->between("src.created_at", ":period_begin", ":period_end"))
            ->setParameter("period_begin", $period->getStartDate())
            ->setParameter("period_end", $period->getEndDate());

        if ($project_id > 0) {
            $qb = $qb->andWhere("src.project = :project_id")
                ->setParameter("project_id", $project_id);
        }

        if ($owner_id > 0) {
            $qb = $qb->andWhere("src.owner = :owner_id")
                ->setParameter("owner_id", $owner_id);
        }

        if ($user_group_id > 0) {
            $qbGroups = $this->getEntityManager()->createQueryBuilder();
            $qbGroups = $qbGroups
                ->select("ug_users.id")
                ->from(UserGroup::class, "ug")
                ->leftJoin("ug.users", "ug_users")
                ->andWhere("ug.id = :user_group_id");

            $qb = $qb->andWhere($qb->expr()->in("src.owner", $qbGroups->getDQL()))
                ->setParameter("user_group_id", $user_group_id);
        }

        if (count($tag_ids) > 0) {
            $qbCSSTags = $this->getEntityManager()->createQueryBuilder();
            $qbCSSTags = $qbCSSTags
                ->select("css.id")
                ->from(Contact::class, "css")
                ->leftJoin("css.tags", "css_tags");

            if (in_array(0, $tag_ids)) {
                // Удалить элемент с нулевым значением.
                unset($tag_ids[array_search(0, $tag_ids)]);

                if (count($tag_ids) > 0) {
                    $qbCSSTags = $qbCSSTags
                        ->andWhere($qbCSSTags->expr()->in("css_tags.id", ":tag_ids"))
                        ->orWhere($qbCSSTags->expr()->isNull("css.id"));

                    $qb = $qb->andWhere($qb->expr()->in("src.contact", $qbCSSTags->getDQL()))
                        ->setParameter("tag_ids", $tag_ids);
                } else {
                    $qbCSSTags = $qbCSSTags
                        ->andWhere($qbCSSTags->expr()->isNull("css_tags.id"));
                    $qb = $qb->andWhere($qb->expr()->in("src.contact", $qbCSSTags->getDQL()));
                }
            } else {
                $qbCSSTags = $qbCSSTags
                    ->andWhere($qbCSSTags->expr()->in("css_tags.id", ":tag_ids"));

                $qb = $qb->andWhere($qb->expr()->in("src.contact", $qbCSSTags->getDQL()))
                    ->setParameter("tag_ids", $tag_ids);
            }

        }

        if (count($status_ids) > 0) {
            if (in_array(0, $status_ids)) {
                unset($status_ids[array_search(0, $status_ids)]);
                if (count($status_ids) > 0) {
                    // Со статусами и без статусов
                    $qb = $qb
                        ->andWhere($qb->expr()->in("src.status", ":status_ids"))
                        ->orWhere($qb->expr()->isNull("src.status"))
                        ->setParameter("status_ids", $status_ids);
                } else {
                    // Без статусов
                    $qb = $qb->andWhere($qb->expr()->isNull("src.status"));
                }
            } else {
                // Со статусами
                $qb = $qb
                    ->andWhere($qb->expr()->in("src.status", ":status_ids"))
                    ->setParameter("status_ids", $status_ids);
            }
        }

        $qb = $qb->setFirstResult($offset);
        $qb = $qb->setMaxResults($count);

        foreach ($order_by as $name => $item) {
            $qb = $qb->addOrderBy($name, $item);
        }

        $paginator = new Paginator($qb->getQuery());
        $paginator->setUseOutputWalkers(false);

        return $paginator;
    }

    /**
     * @param \DatePeriod $period
     * @param int         $project_id
     * @param int         $owner_id
     * @param int         $user_group_id
     * @param array       $status_ids
     * @param array       $tag_ids
     *
     * @return array
     */
    public function fetchPie(
        \DatePeriod $period,
        int         $project_id = 0,
        int         $owner_id = 0,
        int         $user_group_id = 0,
        array       $status_ids = [],
        array       $tag_ids = []
    ): array
    {
        $qb = $this->createQueryBuilder("src")
            ->select("sta as id");

        $qb = $qb->leftJoin("src.project", "project");
        $qb = $qb->leftJoin("src.owner", "owner");
        $qb = $qb->leftJoin("src.contact", "contact");
        $qb = $qb->leftJoin("src.status", "status");
        $qb = $qb->leftJoin("status.group", "status_group");

        $qb = $qb
            ->select("status.id as status_id")
            ->addSelect("status.name as status_name")
            ->addSelect("status_group.color as status_color")
            ->addSelect("project.name as project_name")
            ->addSelect("COUNT(src.id) as total");

        $qb = $qb->andWhere($qb->expr()->between("src.created_at", ":period_begin", ":period_end"))
            ->setParameter("period_begin", $period->getStartDate())
            ->setParameter("period_end", $period->getEndDate());

        if ($project_id > 0) {
            $qb = $qb->andWhere("src.project = :project_id")
                ->setParameter("project_id", $project_id);
        }

        if ($owner_id > 0) {
            $qb = $qb->andWhere("src.owner = :owner_id")
                ->setParameter("owner_id", $owner_id);
        }

        if ($user_group_id > 0) {
            $qbGroups = $this->getEntityManager()->createQueryBuilder();
            $qbGroups = $qbGroups
                ->select("ug_users.id")
                ->from(UserGroup::class, "ug")
                ->leftJoin("ug.users", "ug_users")
                ->andWhere("ug.id = :user_group_id");

            $qb = $qb->andWhere($qb->expr()->in("src.owner", $qbGroups->getDQL()))
                ->setParameter("user_group_id", $user_group_id);
        }

        if (count($tag_ids) > 0) {
            $qbCSSTags = $this->getEntityManager()->createQueryBuilder();
            $qbCSSTags = $qbCSSTags
                ->select("css.id")
                ->from(Contact::class, "css")
                ->leftJoin("css.tags", "css_tags");

            if (in_array(0, $tag_ids)) {
                // Удалить элемент с нулевым значением.
                unset($tag_ids[array_search(0, $tag_ids)]);

                if (count($tag_ids) > 0) {
                    $qbCSSTags = $qbCSSTags
                        ->andWhere($qbCSSTags->expr()->in("css_tags.id", ":tag_ids"))
                        ->orWhere($qbCSSTags->expr()->isNull("css.id"));

                    $qb = $qb->andWhere($qb->expr()->in("src.contact", $qbCSSTags->getDQL()))
                        ->setParameter("tag_ids", $tag_ids);
                } else {
                    $qbCSSTags = $qbCSSTags
                        ->andWhere($qbCSSTags->expr()->isNull("css_tags.id"));
                    $qb = $qb->andWhere($qb->expr()->in("src.contact", $qbCSSTags->getDQL()));
                }
            } else {
                $qbCSSTags = $qbCSSTags
                    ->andWhere($qbCSSTags->expr()->in("css_tags.id", ":tag_ids"));

                $qb = $qb->andWhere($qb->expr()->in("src.contact", $qbCSSTags->getDQL()))
                    ->setParameter("tag_ids", $tag_ids);
            }

        }

        if (count($status_ids) > 0) {
            if (in_array(0, $tag_ids)) {
                unset($status_ids[array_search(0, $status_ids)]);
                if (count($status_ids) > 0) {
                    // Со статусами и без статусов
                    $qb = $qb
                        ->andWhere($qb->expr()->in("src.status", ":status_ids"))
                        ->orWhere($qb->expr()->isNull("src.status"))
                        ->setParameter("status_ids", $status_ids);
                } else {
                    // Без статусов
                    $qb = $qb->andWhere($qb->expr()->isNull("src.status"));
                }
            } else {
                // Со статусами
                $qb = $qb
                    ->andWhere($qb->expr()->in("src.status", ":status_ids"))
                    ->setParameter("status_ids", $status_ids);
            }
        }


        $qb = $qb->addGroupBy("status.id");
        $qb = $qb->addGroupBy("status.name");
        $qb = $qb->addGroupBy("status_group.color");
        $qb = $qb->addGroupBy("project.name");


        return $qb->getQuery()->getArrayResult();
    }
}
