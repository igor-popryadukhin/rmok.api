<?php


namespace Src\Security\Voter;

/**
 * Interface VoterInterface
 *
 * @package Src\Security\Admin\Voter
 */
interface VoterInterface
{
    static public function getAttributes();
    static public function getName();
}
