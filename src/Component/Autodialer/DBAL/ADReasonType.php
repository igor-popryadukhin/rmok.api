<?php

namespace App\Component\Autodialer\DBAL;

use Doctrine\DBAL\Platforms\AbstractPlatform;
use Doctrine\DBAL\Types\Type;

/**
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class ADReasonType extends Type
{

    const TYPE_NAME = "ad_reason";

    /** Other end has hungup */
    const AST_CONTROL_HANGUP = "ast_control_hangup";
    /** Local ring */
    const AST_CONTROL_RING = "ast_control_ring";
    /** Remote end is ringing */
    const AST_CONTROL_RINGING = "ast_control_ringing";
    /** Remote end has answered */
    const AST_CONTROL_ANSWER = "ast_control_answer";
    /** Remote end is busy */
    const AST_CONTROL_BUSY = "ast_control_busy";
    /** Make it go off hook */
    const AST_CONTROL_TAKEOFFHOOK = "ast_control_takeoffhook";
    /** Make it go off hook */
    const AST_CONTROL_OFFHOOK = "ast_control_offhook";
    /** Congestion (circuits busy) */
    const AST_CONTROL_CONGESTION = "ast_control_congestion";
    /** Flash hook */
    const AST_CONTROL_FLASH = "ast_control_flash";
    /** Wink */
    const AST_CONTROL_WINK = "ast_control_wink";
    /** Set a low-level option */
    const AST_CONTROL_OPTION = "ast_control_option";
    /** Key Radio */
    const AST_CONTROL_RADIO_KEY = "ast_control_radio_key";
    /** Un-Key Radio */
    const AST_CONTROL_RADIO_UNKEY = "ast_control_radio_unkey";
    /** Indicate PROGRESS */
    const AST_CONTROL_PROGRESS = "ast_control_progress";
    /** Indicate CALL PROCEEDING */
    const AST_CONTROL_PROCEEDING = "ast_control_proceeding";
    /** Indicate call is placed on hold */
    const AST_CONTROL_HOLD = "ast_control_hold";
    /** Indicate call is left from hold */
    const AST_CONTROL_UNHOLD = "ast_control_unhold";
    /** Indicate video frame update */
    const AST_CONTROL_VIDUPDATE = "ast_control_vidupdate";
    /** T38 state change request/notification \deprecated This is no longer supported. Use AST_CONTROL_T38_PARAMETERS instead. */
    const _XXX_AST_CONTROL_T38 = "_xxx_ast_control_t38";
    /** Indicate source of media has changed */
    const AST_CONTROL_SRCUPDATE = "ast_control_srcupdate";
    /** Indicate status of a transfer request */
    const AST_CONTROL_TRANSFER = "ast_control_transfer";
    /** Indicate connected line has changed */
    const AST_CONTROL_CONNECTED_LINE = "ast_control_connected_line";
    /** Indicate redirecting id has changed */
    const AST_CONTROL_REDIRECTING = "ast_control_redirecting";
    /** T38 state change request/notification with parameters */
    const AST_CONTROL_T38_PARAMETERS = "ast_control_t38_parameters";
    /** Indication that Call completion service is possible */
    const AST_CONTROL_CC = "ast_control_cc";
    /** Media source has changed and requires a new RTP SSRC */
    const AST_CONTROL_SRCCHANGE = "ast_control_srcchange";
    /** Tell ast_read to take a specific action */
    const AST_CONTROL_READ_ACTION = "ast_control_read_action";
    /** Advice of Charge with encoded generic AOC payload */
    const AST_CONTROL_AOC = "ast_control_aoc";
    /** Indicate that this position was the end of the channel queue for a softhangup. */
    const AST_CONTROL_END_OF_Q = "ast_control_end_of_q";
    /** Indication that the extension dialed is incomplete */
    const AST_CONTROL_INCOMPLETE = "ast_control_incomplete";
    /** Indicate that the caller is being malicious. */
    const AST_CONTROL_MCID = "ast_control_mcid";
    /** Interrupt the bridge and have it update the peer */
    const AST_CONTROL_UPDATE_RTP_PEER = "ast_control_update_rtp_peer";
    /** Contains an update to the protocol-specific cause-code stored for branching dials */
    const AST_CONTROL_PVT_CAUSE_CODE = "ast_control_pvt_cause_code";
    /** A masquerade is about to begin/end. (Never sent as a frame but directly with ast_indicate_data().) */
    const AST_CONTROL_MASQUERADE_NOTIFY = "ast_control_masquerade_notify";
    /** Channel indication that a stream topology change has been requested */
    const AST_CONTROL_STREAM_TOPOLOGY_REQUEST_CHANGE = "ast_control_stream_topology_request_change";
    /** Channel indication that a stream topology change has occurred */
    const AST_CONTROL_STREAM_TOPOLOGY_CHANGED = "ast_control_stream_topology_changed";
    /** Channel indication that one of the source streams has changed its source */
    const AST_CONTROL_STREAM_TOPOLOGY_SOURCE_CHANGED = "ast_control_stream_topology_source_changed";

    /**
     * @return string[]
     */
    public static function toArray(): array
    {
        return [
            self::AST_CONTROL_HANGUP,
            self::AST_CONTROL_RING,
            self::AST_CONTROL_RINGING,
            self::AST_CONTROL_ANSWER,
            self::AST_CONTROL_BUSY,
            self::AST_CONTROL_TAKEOFFHOOK,
            self::AST_CONTROL_OFFHOOK,
            self::AST_CONTROL_CONGESTION,
            self::AST_CONTROL_FLASH,
            self::AST_CONTROL_WINK,
            self::AST_CONTROL_OPTION,
            self::AST_CONTROL_RADIO_KEY,
            self::AST_CONTROL_RADIO_UNKEY,
            self::AST_CONTROL_PROGRESS,
            self::AST_CONTROL_PROCEEDING,
            self::AST_CONTROL_HOLD,
            self::AST_CONTROL_UNHOLD,
            self::AST_CONTROL_VIDUPDATE,
            self::_XXX_AST_CONTROL_T38,
            self::AST_CONTROL_SRCUPDATE,
            self::AST_CONTROL_TRANSFER,
            self::AST_CONTROL_CONNECTED_LINE,
            self::AST_CONTROL_REDIRECTING,
            self::AST_CONTROL_T38_PARAMETERS,
            self::AST_CONTROL_CC,
            self::AST_CONTROL_SRCCHANGE,
            self::AST_CONTROL_READ_ACTION,
            self::AST_CONTROL_AOC,
            self::AST_CONTROL_END_OF_Q,
            self::AST_CONTROL_INCOMPLETE,
            self::AST_CONTROL_MCID,
            self::AST_CONTROL_UPDATE_RTP_PEER,
            self::AST_CONTROL_PVT_CAUSE_CODE,
            self::AST_CONTROL_MASQUERADE_NOTIFY,
            self::AST_CONTROL_STREAM_TOPOLOGY_REQUEST_CHANGE,
            self::AST_CONTROL_STREAM_TOPOLOGY_CHANGED,
            self::AST_CONTROL_STREAM_TOPOLOGY_SOURCE_CHANGED,
        ];
    }

    /**
     * @param mixed $value
     *
     * @return string|null
     */
    public static function convertToString(mixed $value): ?string
    {
        switch ($value) {
            case 1: return self::AST_CONTROL_HANGUP;
            case 2: return self::AST_CONTROL_RING;
            case 3: return self::AST_CONTROL_RINGING;
            case 4: return self::AST_CONTROL_ANSWER;
            case 5: return self::AST_CONTROL_BUSY;
            case 6: return self::AST_CONTROL_TAKEOFFHOOK;
            case 7: return self::AST_CONTROL_OFFHOOK;
            case 8: return self::AST_CONTROL_CONGESTION;
            case 9: return self::AST_CONTROL_FLASH;
            case 10: return self::AST_CONTROL_WINK;
            case 11: return self::AST_CONTROL_OPTION;
            case 12: return self::AST_CONTROL_RADIO_KEY;
            case 13: return self::AST_CONTROL_RADIO_UNKEY;
            case 14: return self::AST_CONTROL_PROGRESS;
            case 15: return self::AST_CONTROL_PROCEEDING;
            case 16: return self::AST_CONTROL_HOLD;
            case 17: return self::AST_CONTROL_UNHOLD;
            case 18: return self::AST_CONTROL_VIDUPDATE;
            case 19: return self::_XXX_AST_CONTROL_T38;
            case 20: return self::AST_CONTROL_SRCUPDATE;
            case 21: return self::AST_CONTROL_TRANSFER;
            case 22: return self::AST_CONTROL_CONNECTED_LINE;
            case 23: return self::AST_CONTROL_REDIRECTING;
            case 24: return self::AST_CONTROL_T38_PARAMETERS;
            case 25: return self::AST_CONTROL_CC;
            case 26: return self::AST_CONTROL_SRCCHANGE;
            case 27: return self::AST_CONTROL_READ_ACTION;
            case 28: return self::AST_CONTROL_AOC;
            case 29: return self::AST_CONTROL_END_OF_Q;
            case 30: return self::AST_CONTROL_INCOMPLETE;
            case 31: return self::AST_CONTROL_MCID;
            case 32: return self::AST_CONTROL_UPDATE_RTP_PEER;
            case 33: return self::AST_CONTROL_PVT_CAUSE_CODE;
            case 34: return self::AST_CONTROL_MASQUERADE_NOTIFY;
            case 35: return self::AST_CONTROL_STREAM_TOPOLOGY_REQUEST_CHANGE;
            case 36: return self::AST_CONTROL_STREAM_TOPOLOGY_CHANGED;
            case 37: return self::AST_CONTROL_STREAM_TOPOLOGY_SOURCE_CHANGED;
            default: return null;
        }
    }

    /**
     * @param array            $column
     * @param AbstractPlatform $platform
     *
     * @return string
     */
    public function getSQLDeclaration(array $column, AbstractPlatform $platform)
    {
        return "TINYINT(1)";
    }

    /**
     * @param mixed            $value
     * @param AbstractPlatform $platform
     *
     * @return string|null
     */
    public function convertToPHPValue($value, AbstractPlatform $platform): ?string
    {
        return self::convertToString($value);
    }

    /**
     * @param mixed            $value
     * @param AbstractPlatform $platform
     *
     * @return mixed
     */
    public function convertToDatabaseValue($value, AbstractPlatform $platform)
    {
        return self::convertToInt($value);
    }

    /**
     * @param $value
     *
     * @return int|null
     */
    public static function convertToInt($value): ?int
    {
        switch ($value) {
            case self::AST_CONTROL_HANGUP: return 1;
            case self::AST_CONTROL_RING: return 2;
            case self::AST_CONTROL_RINGING: return 3;
            case self::AST_CONTROL_ANSWER: return 4;
            case self::AST_CONTROL_BUSY: return 5;
            case self::AST_CONTROL_TAKEOFFHOOK: return 6;
            case self::AST_CONTROL_OFFHOOK: return 7;
            case self::AST_CONTROL_CONGESTION: return 8;
            case self::AST_CONTROL_FLASH: return 9;
            case self::AST_CONTROL_WINK: return 10;
            case self::AST_CONTROL_OPTION: return 11;
            case self::AST_CONTROL_RADIO_KEY: return 12;
            case self::AST_CONTROL_RADIO_UNKEY: return 13;
            case self::AST_CONTROL_PROGRESS: return 14;
            case self::AST_CONTROL_PROCEEDING: return 15;
            case self::AST_CONTROL_HOLD: return 16;
            case self::AST_CONTROL_UNHOLD: return 17;
            case self::AST_CONTROL_VIDUPDATE: return 18;
            case self::_XXX_AST_CONTROL_T38: return 19;
            case self::AST_CONTROL_SRCUPDATE: return 20;
            case self::AST_CONTROL_TRANSFER: return 21;
            case self::AST_CONTROL_CONNECTED_LINE: return 22;
            case self::AST_CONTROL_REDIRECTING: return 23;
            case self::AST_CONTROL_T38_PARAMETERS: return 24;
            case self::AST_CONTROL_CC: return 25;
            case self::AST_CONTROL_SRCCHANGE: return 26;
            case self::AST_CONTROL_READ_ACTION: return 27;
            case self::AST_CONTROL_AOC: return 28;
            case self::AST_CONTROL_END_OF_Q: return 29;
            case self::AST_CONTROL_INCOMPLETE: return 30;
            case self::AST_CONTROL_MCID: return 31;
            case self::AST_CONTROL_UPDATE_RTP_PEER: return 32;
            case self::AST_CONTROL_PVT_CAUSE_CODE: return 33;
            case self::AST_CONTROL_MASQUERADE_NOTIFY: return 34;
            case self::AST_CONTROL_STREAM_TOPOLOGY_REQUEST_CHANGE: return 35;
            case self::AST_CONTROL_STREAM_TOPOLOGY_CHANGED: return 36;
            case self::AST_CONTROL_STREAM_TOPOLOGY_SOURCE_CHANGED: return 37;
            default:
                return null;
        }
    }

    /**
     * @return string
     */
    public function getName(): string
    {
        return self::TYPE_NAME;
    }

    /**
     * @param AbstractPlatform $platform
     *
     * @return bool
     */
    public function requiresSQLCommentHint(AbstractPlatform $platform): bool
    {
        return true;
    }
}