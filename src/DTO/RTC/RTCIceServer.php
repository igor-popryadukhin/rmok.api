<?php

namespace Src\DTO\RTC;

/**
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class RTCIceServer
{
    public function __construct(
        public string $credential = "",
        public string $username = "",
        public string $credentialType = "password",
        public string|array $urls = []
    ){}
}