<?php

namespace App\DTO;

/**
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class AutodialerCallItem
{
    public function __construct(
        public ?int       $id,
        public ?string    $priority,
        public ?string    $progress,
        public ?int       $attempts_left,
        public ?bool      $is_calling,
        public ?int       $contact_id,
        public ?string    $contact_name,
        public ?string    $contact_tz,
        public ?int       $status_id,
        public ?string    $status_name,
        public ?string    $status_color,
        public ?\DateTime $last_call_at,
        public ?\DateTime $next_call_in_at,
        public ?\DateTime $created_at,
        public ?string    $external_status,
        public ?string    $internal_status,
    )
    {
    }
}