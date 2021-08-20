<?php


namespace Src\Security\Voter;


use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;

/**
 * Class ContactVoter
 *
 * @package Src\Security\Voter
 */
class ContactVoter extends AbstractVoter implements VoterInterface
{
    public const CREATE = 'contact.create';
    public const SEE_ALL_CONTACTS = 'SEE_ALL_CONTACTS';
    public const TRANSFER_CONTACTS = 'TRANSFER_CONTACTS';
    public const IMPORT_EXPORT_CONTACTS = 'IMPORT_EXPORT_CONTACTS';
//    public const FILTER_PROJECT = 'contact.filter_project';
//    public const FILTER_STATUS = 'contact.filter_status';
//    public const FILTER_USER = 'contact.filter_user';
//    public const FILTER_GROUP = 'contact.filter_group';
//    public const FILTER_TAG = 'contact.filter_tag';
//    public const FILTER_TASK = 'contact.filter_task';
//    public const FILTER_CALL = 'contact.filter_call';
//    public const FILTER_CREATED = 'contact.filter_created';
    /**
     * Просмотр контактов за пределами своей группы
     */
//    public const VIEW_OUTSIDE_GROUP = 'contact.view_outside_group';
//    public const VIEW_OUTSIDE_PROJECT = 'contact.view_outside_project';
//    public const EDIT = 'contact.edit';
//    public const DELETE = 'contact.delete';
//    public const VIEW_PHONE = 'contact.view_phone';
//    public const TRANSFER = 'contact.transfer';

    static public function getName(): string
    {
        return 'Contacts';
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
            self::SEE_ALL_CONTACTS,
            self::TRANSFER_CONTACTS,
            self::IMPORT_EXPORT_CONTACTS,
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
