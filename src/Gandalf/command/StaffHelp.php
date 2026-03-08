<?php


namespace Gandalf\command;


use Gandalf\Main;
use pocketmine\command\CommandSender;

class StaffHelp extends BaseCommand
{

    public const CMD_NAME = "staffhelp";

    public function __construct(Main $plugin)
    {
        parent::__construct($plugin, self::CMD_NAME, "Staff help commands", "<page>");
    }

    public function execute(CommandSender $sender, string $commandLabel, array $args)
    {
        if (!$this->func->permissionCheck($sender, Permissions::getPermission(self::CMD_NAME))) return;
        if (isset($args[1])) {
            $this->sendMessage($sender, "§cUsage: /staffhelp <page>");
            return;
        }
        $staffhelp = [
            "alias" => "View alts used by a player / accounts used on same device",
            "disguise" => "Gives a nick, changes skin, new nametag",
            "oplist" => "View OPs on the server.",
            "defskin" => "Censor skin of a player to default.",
            "glasses" => "Glasses mode, tap on the player to get their info. /gls",
            "seeench" => "See Enchantments on a player's equipment.",
            "seeitem" => "See details of a player's equipment.",
            "bypass" => "Add a player to Proxy bypass List",
            "rmbypass" => "Remove a player from Proxy bypass List",
            "cmdsearch" => "Check if player has permission to use the command",
            "flysearch" => "Check if player has access to /fly (temp and perm)",
            "bypasslist" => "View the Proxy bypass List",
            "wlist" => "List of all Players in certain world",
            "nvision" => "Night Vision on/off! or use /nv",
            "near" => "See players around you",
            "spawn <player>" => "Teleport a player to spawn",
            "warn" => "Warn players for breaking a rule",
            "warnsearch" => "All live warnings of a player",
            "rmwarn" => "Remove a warning by warn id",
            "tempban" => "Temporarily ban a player! or use /tb",
            "tbno" => "Temporarily ban a player with no auto offense",
            "etbno" => "Edit Temp ban of a player with no auto offense",
            "etb" => "Edit Temp ban of a player!",
            "setb" => "Silent Edit Temp ban of a player!",
            "stempban" => "Silently Temporarily ban a player! or use /stb",
            "bancid" => "Ban CId/Device of a player!",
            "sbancid" => "Silently Ban CId/Device of a player!",
            "ebancid" => "Edit Ban CId/Device of a player!",
            "sebancid" => "Silently Edit Ban CId/Device of a player!",
            "unbancid" => "Unban CId/Device of a player!",
            "bancidlist" => "List of Banned CId/Device players!",
            "bancidsearch" => "Check if player is banned CId/Device or not!",
            "staffchat" => "Staff chat! /schat",
            "stafflist" => "See which staff is online! /sl",
            "freeze" => "Freeze/Unfreeze a player!",
            "modlogs" => "View moderation logs with filters",
            "spec" => "Get in spectate mode! or use /spec",
            "votesearch" => "Search if a player has voted and claimed it - data by website!",
            "seeeffects" => "See a players effects!",
            "spec random" => "spectate a ramdom person!",
            "gmc" => "Get in creative mode!",
            "gms" => "Get in survival mode!",
            "vanish" => "Become invisible to players!",
            "state" => "See the current server status/load",
            "fly" => "Fly on server!",
            "ban" => "Perm Ban an account!",
            "eban" => "Edit Perm Ban of an account!",
            "sban" => "Silently Perm Ban an account!",
            "seban" => "Silently Edit a Perm Ban!",
            "unban" => "Unban an account!",
            "banlist" => "Perm Ban list",
            "banip" => "Ban IP of a player!",
            "ebanip" => "Edit Ban IP of a player!",
            "sbanip" => "Silently Ban IP of a player!",
            "sebanip" => "Silently Edit Ban IP of a player!",
            "unbanip" => "Unban ip of a player!",
            "biplist" => "IP Ban list",
            "bipsearch" => "IP Ban Search",
            "mute" => "Mute a player",
            "unmute" => "Unmute a player",
            "kick" => "Kick a player!",
            "skick" => "Silently Kick a player!",
            "fkick" => "Force Kick a player till restart!",
            "sfkick" => "Silently Force Kick a player till restart!",
            "rmfkick" => "Remove Force Kick from a player",
            "koth <start | stop>" => "Start/Stop KOTH Event!",
            "untempban" => "Pardon a temporarily banned player! or use /utb",
            "utbno" => "Pardon a temporarily banned player with no auto offense remove",
            "tblist" => "List of temporarily banned players! or use /tblist",
            "tbsearch" => "Check time left for temporarily banned player! or use /tbsearch",
            "offense" => "Check offense of a player!",
            "addoffense" => "Add 1 offense to a player!",
            "rmoffense" => "Remove 1 offense of a player!",
        ];
        if (!isset($args[0])) $page = 1;
        else {
            if (!is_int((int) $args[0]) or $args[0] < 1) {
                $this->sendMessage($sender, "§4[Error]§e That page cannot be found.");
                return;
            } else    $page = (int)$args[0];
        }
        $this->func->sendListPages($sender, $staffhelp, "Staff Help", $page);
    }

}