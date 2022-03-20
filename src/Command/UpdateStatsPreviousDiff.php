<?php
namespace App\Command;

use App\Repository\StatisticManagerEmploymentRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

class UpdateStatsPreviousDiff extends Command
{
    /** @var EntityManagerInterface $entityManager */
    private EntityManagerInterface $entityManager;

    /** @var StatisticManagerEmploymentRepository $repository */
    private StatisticManagerEmploymentRepository $repository;

    /**
     * MakeUser UpdateStatsPreviousDiff.
     *
     * @param EntityManagerInterface $entityManager
     * @param StatisticManagerEmploymentRepository $repository
     */
    public function __construct(EntityManagerInterface $entityManager, StatisticManagerEmploymentRepository $repository)
    {
        parent::__construct();
        $this->entityManager = $entityManager;
        $this->repository = $repository;
    }

    protected function configure(): void
    {
        $this
            ->setName("app:update-stats-previous-diff")
            ->setDescription("Установить поле stats_activities.previos_diff пауса от последнего звонка")
            ->setHelp("Эта команда позволит вам установить поле stats_activities.previos_diff, пауса от последнего звонка");

    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {

        echo "Loading data...\r\n";

        $conn = $this->entityManager->getConnection();
        $sql = 'SELECT COUNT(id) as `count`          
            FROM stats_activities WHERE `type` in (1, 2) AND previous_diff IS NULL';

        $stmt = $conn->prepare($sql);
        $stmt->execute();
        $result = $stmt->fetch();
        $total = (int)$result['count'];

        echo "Start process for " . $total . " rows:\r\n";
        $loaded = 0;
        $fixed = 0;


        $conn2 = $this->entityManager->getConnection();
        while(1) {

            echo " Loading...";

            $sql = '
            SELECT id,
                   IFNULL(TIME_TO_SEC(TIMEDIFF(start_action_at, (SELECT end_action_at FROM stats_activities WHERE
                       user_id=sa.user_id AND
                       type=1 AND
                       end_action_at < sa.start_action_at
                                                                 ORDER BY end_action_at DESC
                                                                 LIMIT 1))) , 0) diff_prev
            
            FROM stats_activities sa WHERE `type` in (1, 2)AND previous_diff IS NULL ORDER BY start_action_at ASC LIMIT 20
            ';

            $stmt2 = $conn2->prepare($sql);
            $stmt2->execute();
            $result2 = $stmt2->fetchAll();

            $count = count($result2);
            $loaded += $count;

            $i = 0;
            foreach ($result2 as $data) {
                $id = $data['id'];
                $diff_prev = $data['diff_prev'];

                $fixed += $conn2->exec("UPDATE stats_activities SET previous_diff=" . $diff_prev . " WHERE id=".$id);

                /*$activity = $this->repository->find($id);

                if ($activity instanceof StatsActivity) {
                    $activity->setPreviousDiff($diff_prev);

                    $this->entityManager->persist($activity);
                    $this->entityManager->flush();
                    $this->entityManager->clear();

                } */

                echo "\r Total:$total  loaded: $loaded  fixed: $fixed ";
                if($fixed >= $total) {
                    break;
                }
            }

            if($count == 0 || $loaded >= $total || $fixed >= $total) {
                break;
            }
        }

        echo "\r\n finished:\r\n";

        return Command::SUCCESS;

        // or return this if some error happened during the execution
        // (it's equivalent to returning int(1))
        // return Command::FAILURE;
    }
}