<?php


namespace App\DBAL;


use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Types\Type;

/**
 * Class ContactCallOriginatorType
 *
 * @package App\DBAL
 */
class ContactCallCauseType extends Type
{

    const TYPE_NAME = 'contact_call_cause_type';

    const ADDRESS_INCOMPLETE = "Address Incomplete";
    const AUTHENTICATION_ERROR = "Authentication Error";
    const BAD_MEDIA_DESCRIPTION = "Bad Media Description";
    const BUSY = "Busy";
    const BYE = "Terminated";
    const CANCELED = "Canceled";
    const CONNECTION_ERROR = "Connection Error";
    const DIALOG_ERROR = "Dialog Error";
    const EXPIRES = "Expires";
    const INCOMPATIBLE_SDP = "Incompatible SDP";
    const INTERNAL_ERROR = "Internal Error";
    const MISSING_SDP = "Missing SDP";
    const NOT_FOUND = "Not Found";
    const NO_ACK = "No ACK";
    const NO_ANSWER = "No Answer";
    const REDIRECTED = "Redirected";
    const REJECTED = "Rejected";
    const REQUEST_TIMEOUT = "Request Timeout";
    const RTP_TIMEOUT = "RTP Timeout";
    const SIP_FAILURE_CODE = "SIP Failure Code";
    const UNAVAILABLE = "Unavailable";
    const USER_DENIED_MEDIA_ACCESS = "User Denied Media Access";
    const WEBRTC_ERROR = "WebRTC Error";
    const UNKNOWN = "Unknown";

    /**
     * @return string[]
     */
    public static function toArray(): array
    {
        return [
            self::ADDRESS_INCOMPLETE,
            self::AUTHENTICATION_ERROR,
            self::BAD_MEDIA_DESCRIPTION,
            self::BUSY,
            self::BYE,
            self::CANCELED,
            self::CONNECTION_ERROR,
            self::DIALOG_ERROR,
            self::EXPIRES,
            self::INCOMPATIBLE_SDP,
            self::INTERNAL_ERROR,
            self::MISSING_SDP,
            self::NOT_FOUND,
            self::NO_ACK,
            self::NO_ANSWER,
            self::REDIRECTED,
            self::REJECTED,
            self::REQUEST_TIMEOUT,
            self::RTP_TIMEOUT,
            self::SIP_FAILURE_CODE,
            self::UNAVAILABLE,
            self::USER_DENIED_MEDIA_ACCESS,
            self::WEBRTC_ERROR,
        ];
    }

    /**
     * @param array            $column
     * @param AbstractPlatform $platform
     *
     * @return string
     */
    public function getSQLDeclaration(array $column, AbstractPlatform $platform)
    {
        return "TINYINT(3)";
    }

    /**
     * @param mixed            $value
     * @param AbstractPlatform $platform
     *
     * @return mixed
     */
    public function convertToPHPValue($value, AbstractPlatform $platform)
    {
        switch ($value) {
            case 1:
                return self::ADDRESS_INCOMPLETE;
            case 2:
                return self::AUTHENTICATION_ERROR;
            case 3:
                return self::BAD_MEDIA_DESCRIPTION;
            case 4:
                return self::BUSY;
            case 5:
                return self::BYE;
            case 6:
                return self::CANCELED;
            case 7:
                return self::CONNECTION_ERROR;
            case 8:
                return self::DIALOG_ERROR;
            case 9:
                return self::EXPIRES;
            case 10:
                return self::INCOMPATIBLE_SDP;
            case 11:
                return self::INTERNAL_ERROR;
            case 12:
                return self::MISSING_SDP;
            case 13:
                return self::NOT_FOUND;
            case 14:
                return self::NO_ACK;
            case 15:
                return self::NO_ANSWER;
            case 16:
                return self::REDIRECTED;
            case 17:
                return self::REJECTED;
            case 18:
                return self::REQUEST_TIMEOUT;
            case 19:
                return self::RTP_TIMEOUT;
            case 20:
                return self::SIP_FAILURE_CODE;
            case 21:
                return self::UNAVAILABLE;
            case 22:
                return self::USER_DENIED_MEDIA_ACCESS;
            case 23:
                return self::WEBRTC_ERROR;
            default:
                return self::UNKNOWN;
        }
    }

    /**
     * @param mixed            $value
     * @param AbstractPlatform $platform
     *
     * @return mixed
     */
    public function convertToDatabaseValue($value, AbstractPlatform $platform)
    {
        switch ($value) {
            case self::ADDRESS_INCOMPLETE:
                return 1;
            case self::AUTHENTICATION_ERROR:
                return 2;
            case self::BAD_MEDIA_DESCRIPTION:
                return 3;
            case self::BUSY:
                return 4;
            case self::BYE:
                return 5;
            case self::CANCELED:
                return 6;
            case self::CONNECTION_ERROR:
                return 7;
            case self::DIALOG_ERROR:
                return 8;
            case self::EXPIRES:
                return 9;
            case self::INCOMPATIBLE_SDP:
                return 10;
            case self::INTERNAL_ERROR:
                return 11;
            case self::MISSING_SDP:
                return 12;
            case self::NOT_FOUND:
                return 13;
            case self::NO_ACK:
                return 14;
            case self::NO_ANSWER:
                return 15;
            case self::REDIRECTED:
                return 16;
            case self::REJECTED:
                return 17;
            case self::REQUEST_TIMEOUT:
                return 18;
            case self::RTP_TIMEOUT:
                return 19;
            case self::SIP_FAILURE_CODE:
                return 20;
            case self::UNAVAILABLE:
                return 21;
            case self::USER_DENIED_MEDIA_ACCESS:
                return 22;
            case self::WEBRTC_ERROR:
                return 23;
            default:
                return 0;
        }
    }

    /**
     * @return string
     */
    public function getName()
    {
        return self::TYPE_NAME;
    }

    /**
     * @param AbstractPlatform $platform
     *
     * @return bool
     */
    public function requiresSQLCommentHint(AbstractPlatform $platform)
    {
        return true;
    }
}
