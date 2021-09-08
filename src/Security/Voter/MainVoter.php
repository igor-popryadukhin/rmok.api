<?php


namespace Src\Security\Voter;


use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;

/**
 * Class StatisticVoter
 *
 * @package Src\Security\Voter
 */
class MainVoter extends AbstractVoter implements VoterInterface
{
    public const ROLE_ADMIN = 'ROLE_ADMIN';
    public const ROLE_RCC = 'ROLE_RCC';
    public const ROLE_TEAM_LEADER = 'ROLE_TEAM_LEADER';

    static public function getName(): string
    {
        return 'Main';
    }

    /**
     * @param string $attribute
     * @param mixed  $subject
     *
     * @return bool
     */
    protected function supports(string $attribute, $subject): bool
    {
        return false;
    }

    /**
     * @return array
     */
    static public function getPermissions(): array
    {
        return [
            self::ROLE_ADMIN,
            self::ROLE_RCC,
            self::ROLE_TEAM_LEADER
        ];
    }

    /**
     * @param string         $attribute
     * @param mixed          $subject
     * @param TokenInterface $token
     *
     * @return bool
     */
    protected function voteOnAttribute(string $attribute, $subject, TokenInterface $token): bool
    {
        return false;
    }

}
