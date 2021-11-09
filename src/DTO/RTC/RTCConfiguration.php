<?php

namespace Src\DTO\RTC;

/**
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class RTCConfiguration
{
    /**
     * "balanced" | "max-bundle" | "max-compat"
     */
    public ?string $bundle_policy = "balanced";
    /**
     * @var array
     */
    public array $certificates;
    /**
     * @var int
     */
    public int $ice_candidate_pool_size = 0;
    /**
     * @var array
     */
    public array $ice_servers = [];
    /**
     * "all" | "relay"
     * @var string
     */
    public string $ice_transport_policy = "all";
    /**
     * @var string|null
     */
    public ?string $rtcp_mux_policy = "require";
}