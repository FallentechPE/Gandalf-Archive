<?php


namespace Gandalf\command;


use Gandalf\command\bypass\Bypass;
use Gandalf\command\bypass\BypassList;
use Gandalf\command\bypass\RmBypass;
use Gandalf\command\cidban\BanCID;
use Gandalf\command\cidban\BanCIDList;
use Gandalf\command\cidban\BanCIDSearch;
use Gandalf\command\cidban\EBanCID;
use Gandalf\command\cidban\SBanCID;
use Gandalf\command\cidban\SEBanCID;
use Gandalf\command\cidban\UnbanCID;
use Gandalf\command\didban\BanDID;
use Gandalf\command\didban\BanDIDList;
use Gandalf\command\didban\BanDIDSearch;
use Gandalf\command\didban\EBanDID;
use Gandalf\command\didban\SBanDID;
use Gandalf\command\didban\SEBanDID;
use Gandalf\command\didban\UnbanDID;
use Gandalf\command\hunt\Alias;
use Gandalf\command\hunt\CmdSearch;
use Gandalf\command\hunt\DefSkin;
use Gandalf\command\hunt\Disguise;
use Gandalf\command\hunt\FlySearch;
use Gandalf\command\hunt\Freeze;
use Gandalf\command\hunt\Glasses;
use Gandalf\command\hunt\NightVision;
use Gandalf\command\hunt\ScreenShare;
use Gandalf\command\hunt\SeeEffects;
use Gandalf\command\hunt\SeeEnch;
use Gandalf\command\hunt\SeeItem;
use Gandalf\command\hunt\Spectate;
use Gandalf\command\hunt\Teleport;
use Gandalf\command\hunt\VoteSearch;
use Gandalf\command\hunt\WList;
use Gandalf\command\ipban\BanIP;
use Gandalf\command\ipban\BanIPList;
use Gandalf\command\ipban\BanIPSearch;
use Gandalf\command\ipban\EBanIP;
use Gandalf\command\ipban\SBanIP;
use Gandalf\command\ipban\SEBanIP;
use Gandalf\command\ipban\UnbanIP;
use Gandalf\command\kick\FKick;
use Gandalf\command\kick\Kick;
use Gandalf\command\kick\RmFKick;
use Gandalf\command\kick\SFKick;
use Gandalf\command\kick\SKick;
use Gandalf\command\mute\Mute;
use Gandalf\command\mute\Unmute;
use Gandalf\command\offense\AddOffense;
use Gandalf\command\offense\Offense;
use Gandalf\command\offense\RmOffense;
use Gandalf\command\permban\Ban;
use Gandalf\command\permban\BanList;
use Gandalf\command\permban\BanSearch;
use Gandalf\command\permban\EBan;
use Gandalf\command\permban\SBan;
use Gandalf\command\permban\SEBan;
use Gandalf\command\permban\Unban;
use Gandalf\command\tempban\ETB;
use Gandalf\command\tempban\ETBNO;
use Gandalf\command\tempban\SETB;
use Gandalf\command\tempban\STB;
use Gandalf\command\tempban\TB;
use Gandalf\command\tempban\TBList;
use Gandalf\command\tempban\TBNO;
use Gandalf\command\tempban\TBSearch;
use Gandalf\command\tempban\UTB;
use Gandalf\command\tempban\UTBNO;
use Gandalf\command\warn\RmWarn;
use Gandalf\command\warn\Warn;
use Gandalf\command\warn\WarnSearch;
use Gandalf\GlobalConstants;

final class Permissions
{

    public static array $perms = [
        Bypass::CMD_NAME => GlobalConstants::MOD,
        BypassList::CMD_NAME => GlobalConstants::STAFF,
        RmBypass::CMD_NAME => GlobalConstants::MOD,
        BanCID::CMD_NAME => GlobalConstants::STAFF,
		BanCIDList::CMD_NAME => GlobalConstants::STAFF,
		BanCIDSearch::CMD_NAME => GlobalConstants::STAFF,
		EBanCID::CMD_NAME => GlobalConstants::STAFF,
		SBanCID::CMD_NAME => GlobalConstants::STAFF,
		SEBanCID::CMD_NAME => GlobalConstants::STAFF,
		UnbanCID::CMD_NAME => GlobalConstants::STAFF,
		BanDID::CMD_NAME => GlobalConstants::ADMIN,
		BanDIDList::CMD_NAME => GlobalConstants::ADMIN,
		BanDIDSearch::CMD_NAME => GlobalConstants::ADMIN,
		EBanDID::CMD_NAME => GlobalConstants::ADMIN,
		SBanDID::CMD_NAME => GlobalConstants::ADMIN,
		SEBanDID::CMD_NAME => GlobalConstants::ADMIN,
		UnbanDID::CMD_NAME => GlobalConstants::ADMIN,
        Alias::CMD_NAME => GlobalConstants::STAFF,
        CmdSearch::CMD_NAME => GlobalConstants::TRAINEE,
        FlySearch::CMD_NAME => GlobalConstants::TRAINEE,
        DefSkin::CMD_NAME => GlobalConstants::TRAINEE,
        Disguise::CMD_NAME => GlobalConstants::STAFF,
        Freeze::CMD_NAME => GlobalConstants::STAFF,
        Glasses::CMD_NAME => GlobalConstants::TRAINEE,
        NightVision::CMD_NAME => GlobalConstants::TRAINEE,
        SeeEffects::CMD_NAME => GlobalConstants::TRAINEE,
        SeeEnch::CMD_NAME => GlobalConstants::TRAINEE,
        SeeItem::CMD_NAME => GlobalConstants::TRAINEE,
        Spectate::CMD_NAME => GlobalConstants::TRAINEE,
        Teleport::CMD_NAME => GlobalConstants::MOD,
        VoteSearch::CMD_NAME => GlobalConstants::TRAINEE,
        BanIP::CMD_NAME => GlobalConstants::STAFF,
        BanIPList::CMD_NAME => GlobalConstants::STAFF,
        BanIPSearch::CMD_NAME => GlobalConstants::STAFF,
        EBanIP::CMD_NAME => GlobalConstants::STAFF,
        SBanIP::CMD_NAME => GlobalConstants::STAFF,
        SEBanIP::CMD_NAME => GlobalConstants::STAFF,
        UnbanIP::CMD_NAME => GlobalConstants::STAFF,
        FKick::CMD_NAME => GlobalConstants::TRAINEE,
        Kick::CMD_NAME => GlobalConstants::TRAINEE,
        RmFKick::CMD_NAME => GlobalConstants::TRAINEE,
        SFKick::CMD_NAME => GlobalConstants::TRAINEE,
        SKick::CMD_NAME => GlobalConstants::TRAINEE,
        Mute::CMD_NAME => GlobalConstants::TRAINEE,
        Unmute::CMD_NAME => GlobalConstants::TRAINEE,
        AddOffense::CMD_NAME => GlobalConstants::STAFF,
        Offense::CMD_NAME => GlobalConstants::TRAINEE,
        RmOffense::CMD_NAME => GlobalConstants::STAFF,
        Ban::CMD_NAME => GlobalConstants::STAFF,
        BanList::CMD_NAME => GlobalConstants::STAFF,
        BanSearch::CMD_NAME => GlobalConstants::TRAINEE,
        EBan::CMD_NAME => GlobalConstants::STAFF,
        SBan::CMD_NAME => GlobalConstants::STAFF,
        SEBan::CMD_NAME => GlobalConstants::STAFF,
        Unban::CMD_NAME => GlobalConstants::STAFF,
        ETB::CMD_NAME => GlobalConstants::STAFF,
        ETBNO::CMD_NAME => GlobalConstants::STAFF,
        SETB::CMD_NAME => GlobalConstants::STAFF,
        STB::CMD_NAME => GlobalConstants::STAFF,
        TB::CMD_NAME => GlobalConstants::STAFF,
        TBList::CMD_NAME => GlobalConstants::STAFF,
        TBNO::CMD_NAME => GlobalConstants::STAFF,
        TBSearch::CMD_NAME => GlobalConstants::TRAINEE,
        UTB::CMD_NAME => GlobalConstants::STAFF,
        UTBNO::CMD_NAME => GlobalConstants::STAFF,
        RmWarn::CMD_NAME => GlobalConstants::TRAINEE,
        Warn::CMD_NAME => GlobalConstants::TRAINEE,
        WarnSearch::CMD_NAME => GlobalConstants::TRAINEE,
        ModLog::CMD_NAME => GlobalConstants::STAFF,
        Skin::CMD_NAME => GlobalConstants::MOD,
        StaffChat::CMD_NAME => GlobalConstants::TRAINEE,
        StaffHelp::CMD_NAME => GlobalConstants::TRAINEE,
        StaffList::CMD_NAME => GlobalConstants::TRAINEE,
        State::CMD_NAME => GlobalConstants::TRAINEE,
        Censor::CMD_NAME => GlobalConstants::ADMIN,
        WList::CMD_NAME => GlobalConstants::TRAINEE,
		ScreenShare::CMD_NAME => GlobalConstants::TRAINEE,
		CommandLog::CMD_NAME => GlobalConstants::ADMIN,
    ];

    public static function getPermission(string $cmd): string
    {
        return self::$perms[$cmd] ?? GlobalConstants::TRAINEE;
    }

}