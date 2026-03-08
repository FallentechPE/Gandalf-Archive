<?php


namespace Gandalf\command;


use Gandalf\data\Log;
use Gandalf\LogConstants;
use Gandalf\Main;
use Gandalf\task\async\ResetBansTask;
use pmmp\RconServer\RconCommandSender;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;

class ResetBans extends BaseCommand
{

    public function __construct(Main $plugin)
    {
        parent::__construct($plugin, 'resetbans', 'Reset the bans on a server');
    }

    public function execute(CommandSender $sender, string $commandLabel, array $args): void
    {
        if ($sender instanceof Player && !Main::isTrusted($sender->getName())) {
            $this->sendMessage($sender, "§4[Error]§c No permission");
            return;
        }
        if ($sender instanceof RconCommandSender) {
            if (!isset($args[0]) or isset($args[3])) {
                $this->sendMessage($sender, "§cUsage: /$commandLabel <your name> <blacklist = yes|no> <chargeback = yes|no>");
                return;
            }
            $staff = $args[0];
            $flag = $args[1] ?? "no";
            $flag2 = $args[2] ?? "no";
            if (!$this->pl->getStaffAPI()->isSoftStaff($staff)) {
                $this->sendMessage($sender, "Staff name not found.");
                return;
            }
        } else {
            if (isset($args[2])) {
                $this->sendMessage($sender, "§cUsage: /$commandLabel <blacklist = yes|no> <chargeback = yes|no>");
                return;
            }
            $staff = $sender->getName();
            $flag = $args[0] ?? "no";
            $flag2 = $args[1] ?? "no";
        }
        $flag = strtolower($flag);
        $pos = ["yes", "no"];
        if (!in_array($flag, $pos, true) or !in_array($flag2, $pos, true)) {
            $this->sendMessage($sender, "§c> Usage: /$commandLabel <staff> <blacklist = yes|no> <chargeback = yes|no>");
            return;
        }
        $blacklist = strtolower($flag) === "yes";
        $chargeback = strtolower($flag2) === "yes";
        $this->sendMessage($sender, "Starting Reset ban task ...!");
        $closure = function (?array $_) use ($sender, $staff, $blacklist, $chargeback): void {
            $str = $blacklist ? "including" : "excluding";
            $str2 = $chargeback ? "including" : "excluding";
            $server = Main::$servername;
            $this->pl->sendDiscordMessage("Reset Ban Alert", "Bans were reset\nServer - $server\nStaff - $staff\n$str blacklist\n$str2 chargeback bans\n\nOffenses and warns stay the same", Main::REPORTER_WEBHOOK, "080808");
            Log::record(LogConstants::RESETBAN, '', $staff, "ResetBan was executed $str blacklists and $str2 chargeback bans");
            $this->sendMessage($sender, "Reset ban task complete!");
        };
        $this->plugin->getServer()->getAsyncPool()->submitTask(new ResetBansTask($blacklist, $chargeback, $closure));

    }

}