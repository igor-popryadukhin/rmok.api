<?php

namespace App\Domain\Autodialer\Find;

final class FindItemsNormalize
{
    final public function normalize(array $items): array
    {
        return array_map(function ($item) {
            return [
                'id' => $item['id'],
                'name' => $item['name'],
                'description' => $item['description'],
                'status' => $item['status'],
                'mode' => $item['mode'],
                'contacts_count' => $item['contacts_count'],
                'percentage_completed_calls' => $item['completed_cases_percentage'],
                'project' => [
                    'id' => $item['project_id'],
                    'name' => $item['project_name'],
                ],
            ];
        }, $items);
    }
}
