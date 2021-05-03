<?php


namespace Src\Security\Voter;

/**
 * Interface VoterInterface
 *
 * @package Src\Security\Admin\Voter
 */
interface VoterInterface
{
    static public function getPermissions(): array;

    static public function getName(): string;
}
