<?php


namespace Src\Security\Voter;


use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;

/**
 * Class SectionVoter
 *
 * @package Src\Security\Voter
 */
class SectionVoter extends AbstractVoter implements VoterInterface
{
    public const SECTION_CONTACTS_NEW = 'SECTION_CONTACTS_NEW';
    public const SECTION_USERS = 'SECTION_USERS';
    public const SECTION_GROUPS = 'SECTION_GROUPS';
    public const SECTION_TASKS = 'SECTION_TASKS';
    public const SECTION_PROJECTS = 'SECTION_PROJECTS';
    public const STATISTICS = 'section.statistics';
    public const STATISTICS_RECENT_CALLS = 'section.statistics_recent_calls';
    public const STATISTICS_ALL_CALLS = 'section.statistics_all_calls';
    public const STATISTICS_CALL_COUNT = 'section.statistics_call_count';
    public const STATISTICS_ACTIVITY = 'section.statistics_activity';
    public const STATISTICS_UNAUTHORIZED_BREAKS = 'section.statistics_unauthorized_breaks';
    public const SECTION_CONTACTS = 'SECTION_CONTACTS';
    public const SECTION_DEV_TOOLS = 'SECTION_DEV_TOOLS';
    public const SECTION_INTEGRATIONS = 'SECTION_INTEGRATIONS';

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
            self::SECTION_CONTACTS_NEW,
            self::SECTION_CONTACTS,
            self::SECTION_PROJECTS,
            self::SECTION_TASKS,
            self::STATISTICS,
            self::STATISTICS_RECENT_CALLS,
            self::STATISTICS_ALL_CALLS,
            self::STATISTICS_CALL_COUNT,
            self::STATISTICS_ACTIVITY,
            self::STATISTICS_UNAUTHORIZED_BREAKS,
            self::SECTION_USERS,
            self::SECTION_GROUPS,
            self::SECTION_DEV_TOOLS,
            self::SECTION_INTEGRATIONS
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
