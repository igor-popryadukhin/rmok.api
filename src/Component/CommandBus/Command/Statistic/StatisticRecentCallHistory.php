<?php

namespace App\Component\CommandBus\Command\Statistic;

use App\Classes\Helper;
use App\Component\CommandBus;
use App\Entity;
use DateInterval;
use DatePeriod;
use DateTime;

/**
 * Статистические данные по последним звонкам.
 * ============================================
 * Исторические данные последних совершённых звонков.
 */
class StatisticRecentCallHistory extends CommandBus\AbstractCommand implements CommandBus\CommandBusHandleInterface, CommandBus\CommandBusBeforeHandle
{
    public function beforeHandle(CommandBus\Input\InputInterface $input): void
    {
        if ($input->hasParameter('period')) {
            $period = explode('|', $input->getParameter('period'));

            $date1 = DateTime::createFromFormat('Y-m-d', $period[0]);
            $date2 = DateTime::createFromFormat('Y-m-d', $period[1]);

            $date1->setTime(0, 0, 0);
            $date2->setTime(23, 59, 59);

            $input->setParameter(
                'period',
                new DatePeriod(
                    $date1,
                    new DateInterval('P1D'),
                    $date2
                )
            );
        }

        if ($input->hasParameter('contact_created_at')) {
            $input->setParameter('contact_created_at', Helper::unixtimeToDatePeriod($input->getParameter('contact_created_at')));
        }
    }

    public function handle(CommandBus\Input\InputInterface $input, CommandBus\Output\OutputInterface $output): void
    {
        $order_by = match ($input->getParameter('order_by')) {
            'created_at' => ['src.id' => $input->getParameter('order_direction')], // По дате совершения вызова
            'contact' => ['contact_full_name' => $input->getParameter('order_direction')], // По контакту
            'result' => ['status.id' => $input->getParameter('order_direction')], // По результату
            'comment' => ['src.comment' => $input->getParameter('order_direction')], // По комментарию
            'call_duration' => ['call_duration' => $input->getParameter('order_direction')], // По длительности вызова
            'manager' => ['owner.id' => $input->getParameter('order_direction')], // По менеджеру
            default => ['src.id' => 'DESC']
        };

        // По умолчанию за сегодня
        $defaultPeriod = new DatePeriod(
            (new DateTime())->setTime(0, 0),
            new DateInterval('P1D'),
            (new DateTime())->setTime(23, 59, 59)
        );

        $paginator = $this->getEntityManager()
            ->getRepository(Entity\ContactHistoryRecentCall::class)
            ->fetch(
                // По умолчанию за сегодня
                period: $input->getParameter('period', $defaultPeriod),
                project_id: $input->getParameter('project_id'),
                owner_id: $input->getParameter('owner_id'),
                user_group_id: $input->getParameter('user_group_id'),
                offset: $input->getParameter('offset', 0),
                count: $input->getParameter('count', 100),
                status_ids: $input->getParameter('status_ids'),
                tag_ids: $input->getParameter('tag_ids'),
                order_by: $order_by
            );

        $output->write([
            'meta' => [
                'count' => $paginator->count(),
            ],
            'data' => array_map(fn ($item) => $this->normalize($item), $paginator->getQuery()->getArrayResult()),
        ]);
    }

    private function normalize(array $item): array
    {
        $normalized = [
            'id' => (int) $item['id'],
            'contact' => [
                'id' => (int) $item['contact_id'],
                'name' => $item['contact_full_name'],
            ],
            'project' => [
                'id' => (int) $item['project_id'],
                'name' => $item['project_name'],
            ],
            'audio_record_id' => $item['audio_record_id'],
            'comment' => $item['comment'],
            'created_at' => $item['created_at'],
        ];

        $normalized['call_duration'] = '00:00:00';
        if (!empty($item['call_start_time']) && !empty($item['call_end_time'])) {
            $cst = $item['call_start_time'];
            $cet = $item['call_end_time'];

            $normalized['call_start_time'] = $cst;
            $normalized['call_end_time'] = $cet;

            $seconds = $cet->getTimestamp() - $cst->getTimestamp();
            $normalized['call_duration'] = sprintf(
                '%02d:%02d:%02d',
                round($seconds / 3600),
                round($seconds / 60) % 60,
                $seconds % 60
            );
        }

        if (!empty($item['owner_id'])) {
            $normalized['owner'] = [
                'id' => (int) $item['owner_id'],
                'name' => $item['owner_full_name'],
            ];
        } else {
            $normalized['owner'] = [
                'id' => 0,
                'name' => 'Робот обзвонщик',
            ];
        }

        $normalized['status'] = null;
        if (!empty($item['status_id'])) {
            $normalized['status'] = [
                'id' => (int) $item['status_id'],
                'name' => $item['status_name'],
                'color' => $item['status_color'],
            ];
        }

        return $normalized;
    }
}
