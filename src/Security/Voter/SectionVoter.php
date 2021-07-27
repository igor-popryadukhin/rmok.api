<?php


namespace Src\Security\Voter;


use Src\Entity\User;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;

/**
 * Class SectionVoter
 *
 * @package Src\Security\Voter
 */
class SectionVoter extends AbstractVoter implements VoterInterface
{
    public const LEADS = 'section.leads';
    public const USERS = 'section.users';
    public const ROLES = 'section.roles';
    public const GROUPS = 'section.groups';
    public const PROJECTS = 'section.projects';
    public const STATISTICS = 'section.statistics';
    public const CONTACTS = 'section.contacts';

    static public function getName(): string
    {
        return 'Sections';
    }

    /**
     * @return array
     */
    static public function getPermissions(): array
    {
        return [
            self::CONTACTS,
            self::ROLES,
            self::PROJECTS,
            self::STATISTICS,
            self::USERS,
            self::GROUPS,
        ];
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
     * @param string         $attribute
     * @param mixed          $subject
     * @param TokenInterface $token
     *
     * @return bool
     */
    protected function voteOnAttribute(string $attribute, $subject, TokenInterface $token): bool
    {
        $user = $token->getUser();

        if (!$user instanceof User) {
            return false;
        }

        return false;
    }
}
