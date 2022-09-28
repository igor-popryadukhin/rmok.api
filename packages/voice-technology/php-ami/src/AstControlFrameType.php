<?php

namespace PHPAMI;

/**
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class AstControlFrameType
{
    /** Other end has hungup */
    public const AST_CONTROL_HANGUP = 1;

    /** Local ring */
    public const AST_CONTROL_RING = 2;

    /** Remote end is ringing */
    public const AST_CONTROL_RINGING = 3;

    /** Remote end has answered */
    public const AST_CONTROL_ANSWER = 4;

    /** Remote end is busy */
    public const AST_CONTROL_BUSY = 5;

    /** Make it go off hook */
    public const AST_CONTROL_TAKEOFFHOOK = 6;

    /** Make it go off hook */
    public const AST_CONTROL_OFFHOOK = 7;

    /** Congestion (circuits busy) */
    public const AST_CONTROL_CONGESTION = 8;

    /** Flash hook */
    public const AST_CONTROL_FLASH = 9;

    /** Wink */
    public const AST_CONTROL_WINK = 10;

    /** Set a low-level option */
    public const AST_CONTROL_OPTION = 11;

    /** Key Radio */
    public const AST_CONTROL_RADIO_KEY = 12;

    /** Un-Key Radio */
    public const AST_CONTROL_RADIO_UNKEY = 13;

    /** Indicate PROGRESS */
    public const AST_CONTROL_PROGRESS = 14;

    /** Indicate CALL PROCEEDING */
    public const AST_CONTROL_PROCEEDING = 15;

    /** Indicate call is placed on hold */
    public const AST_CONTROL_HOLD = 16;

    /** Indicate call is left from hold */
    public const AST_CONTROL_UNHOLD = 17;

    /** Indicate video frame update */
    public const AST_CONTROL_VIDUPDATE = 18;

    /** T38 state change request/notification \deprecated This is no longer supported. Use AST_CONTROL_T38_PARAMETERS instead. */
    public const _XXX_AST_CONTROL_T38 = 19;

    /** Indicate source of media has changed */
    public const AST_CONTROL_SRCUPDATE = 20;

    /** Indicate status of a transfer request */
    public const AST_CONTROL_TRANSFER = 21;

    /** Indicate connected line has changed */
    public const AST_CONTROL_CONNECTED_LINE = 22;

    /** Indicate redirecting id has changed */
    public const AST_CONTROL_REDIRECTING = 23;

    /** T38 state change request/notification with parameters */
    public const AST_CONTROL_T38_PARAMETERS = 24;

    /** Indication that Call completion service is possible */
    public const AST_CONTROL_CC = 25;

    /** Media source has changed and requires a new RTP SSRC */
    public const AST_CONTROL_SRCCHANGE = 26;

    /** Tell ast_read to take a specific action */
    public const AST_CONTROL_READ_ACTION = 27;

    /** Advice of Charge with encoded generic AOC payload */
    public const AST_CONTROL_AOC = 28;

    /** Indicate that this position was the end of the channel queue for a softhangup. */
    public const AST_CONTROL_END_OF_Q = 29;

    /** Indication that the extension dialed is incomplete */
    public const AST_CONTROL_INCOMPLETE = 30;

    /** Indicate that the caller is being malicious. */
    public const AST_CONTROL_MCID = 31;

    /** Interrupt the bridge and have it update the peer */
    public const AST_CONTROL_UPDATE_RTP_PEER = 32;

    /** Contains an update to the protocol-specific cause-code stored for branching dials */
    public const AST_CONTROL_PVT_CAUSE_CODE = 33;

    /** A masquerade is about to begin/end. (Never sent as a frame but directly with ast_indicate_data().) */
    public const AST_CONTROL_MASQUERADE_NOTIFY = 34;

    /** Channel indication that a stream topology change has been requested */
    public const AST_CONTROL_STREAM_TOPOLOGY_REQUEST_CHANGE = 35;

    /** Channel indication that a stream topology change has occurred */
    public const AST_CONTROL_STREAM_TOPOLOGY_CHANGED = 36;

    /** Channel indication that one of the source streams has changed its source */
    public const AST_CONTROL_STREAM_TOPOLOGY_SOURCE_CHANGED = 37;
}
