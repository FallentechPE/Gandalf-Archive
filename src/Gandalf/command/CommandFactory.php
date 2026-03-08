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
use Gandalf\command\hunt\Browse;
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
use Gandalf\command\op\Deop;
use Gandalf\command\op\GiveOP;
use Gandalf\command\op\OpList;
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
use Gandalf\command\warn\Warnings;
use Gandalf\command\warn\WarnSearch;
use Gandalf\Main;

final class CommandFactory
{

    public const COMMANDS = [
        Timings::class,
        Ping::class,
        EditAccess::class,
        XUIDRem::class,
        WList::class,
        SeeItem::class,
        ResetBans::class,
        Censor::class,
        Glasses::class,
        Edit::class,
        State::class,
        WDTest::class,
        Browse::class,
        ETBNO::class,
        UTBNO::class,
        TBNO::class,
        Skin::class,
        Restart::class,
        LastSeen::class,
        Locate::class,
        RTime::class,
        StaffHelp::class,
        Offense::class,
        AddOffense::class,
        RmOffense::class,
        Ban::class,
        SBan::class,
        SEBan::class,
        EBan::class,
        Unban::class,
        BanList::class,
        BanSearch::class,
        TBList::class,
        TBSearch::class,
        TBSearch::class,
        ETB::class,
        SETB::class,
        STB::class,
        UTB::class,
        TB::class,
        BanCID::class,
		BanCIDList::class,
		BanCIDSearch::class,
		EBanCID::class,
		SBanCID::class,
		SEBanCID::class,
		UnbanCID::class,
		BanDID::class,
		BanDIDList::class,
		BanDIDSearch::class,
		EBanDID::class,
		SBanDID::class,
		SEBanDID::class,
		UnbanDID::class,
        BanIP::class,
        BanIPList::class,
        BanIPSearch::class,
        EBanIP::class,
        SBanIP::class,
        SEBanIP::class,
        UnbanIP::class,
        Warn::class,
        RmWarn::class,
        WarnSearch::class,
        Rules::class,
        Alias::class,
        Bypass::class,
        RmBypass::class,
        BypassList::class,
        SeeEffects::class,
        CmdSearch::class,
        FlySearch::class,
        VoteSearch::class,
        StaffList::class,
        NightVision::class,
        Kick::class,
        FKick::class,
        SKick::class,
        SFKick::class,
        RmFKick::class,
        Spectate::class,
        Mute::class,
        Unmute::class,
        GiveOP::class,
        Deop::class,
        OpList::class,
        SeeEnch::class,
        Freeze::class,
        Teleport::class,
        DefSkin::class,
        Disguise::class,
        ListPlayer::class,
        StaffChat::class,
        Report::class,
        Warnings::class,
        ModLog::class,
		ScreenShare::class,
		CommandLog::class,
    ];

    private Main $plugin;

    public function __construct(Main $plugin)
    {
        $this->plugin = $plugin;
    }

    public function init(): void
    {
        $commands = [];
        foreach (self::COMMANDS as $commandClass) {
            $commands[] = new $commandClass($this->plugin);
        }
        $this->plugin->getServer()->getCommandMap()->registerAll('Gandalf', $commands);
        $this->plugin->getServer()->getLogger()->info("§f=> §eRegistered §d" . count($commands) . " §ecommands! §f<=");
    }

}