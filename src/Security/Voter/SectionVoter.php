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
    public const CALLING = 'section.calling';
    public const USERS = 'section.users';
    public const TASKS = 'section.tasks';
    public const ROLES = 'section.roles';
    public const GROUPS = 'section.groups';
    public const PROJECTS = 'section.projects';
    public const STATISTICS = 'section.statistics';
    public const STATISTICS_RECENT_CALLS = 'section.statistics_recent_calls';
    public const STATISTICS_ALL_CALLS = 'section.statistics_all_calls';
    public const STATISTICS_CALL_COUNT = 'section.statistics_call_count';
    public const STATISTICS_ACTIVITY = 'section.statistics_activity';
    public const STATISTICS_UNAUTHORIZED_BREAKS = 'section.statistics_unauthorized_breaks';
    public const CONTACTS = 'section.contacts';
    public const DEV_TOOLS = 'section.dev_tools';
    public const INTEGRATIONS = 'section.integrations';
    public const QUEUE = 'section.queue';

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
            self::CALLING,
            self::CONTACTS,
            self::ROLES,
            self::PROJECTS,
            self::TASKS,
            self::STATISTICS,
            self::STATISTICS_RECENT_CALLS,
            self::STATISTICS_ALL_CALLS,
            self::STATISTICS_CALL_COUNT,
            self::STATISTICS_ACTIVITY,
            self::STATISTICS_UNAUTHORIZED_BREAKS,
            self::USERS,
            self::GROUPS,
            self::DEV_TOOLS,
            self::INTEGRATIONS,
            self::QUEUE,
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
        return false;
    }
}
