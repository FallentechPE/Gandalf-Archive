<?php


namespace Gandalf\command;


use Gandalf\Main;
use pocketmine\command\CommandSender;
use pocketmine\utils\Process;

class State extends BaseCommand
{

    public const CMD_NAME = "state";

    public function __construct(Main $plugin)
    {
        parent::__construct($plugin, self::CMD_NAME, "See server current status");
    }

    public function execute(CommandSender $sender, string $commandLabel, array $args)
    {
        if (!$this->func->permissionCheck($sender, Permissions::getPermission(self::CMD_NAME), true)) return;
        if (isset($args[0])) {
            $this->sendFTMessage($sender, "§6Usage: /state");
            return;
        }
        $server = $this->pl->getServer();
        $str = "§cServer status -" . "\n";
        $rUsage = Process::getRealMemoryUsage();
        $mUsage = Process::getAdvancedMemoryUsage();
        $str .= "§fPlayers: §6" . count($server->getOnlinePlayers()) . "\n";
        $str .= "§fCurrent TPS: §6{$server->getTicksPerSecond()}§7/§620" . "\n";
        $str .= "§fAverage TPS: §6{$server->getTicksPerSecondAverage()}§7/§620" . "\n";
        $str .= "§fCPU Load: §6{$server->getTickUsage()}%" . "\n";
        $tracker = $server->getNetwork()->getBandwidthTracker();
        $str .= "§fNetwork Upload: §6" . round($tracker->getSend()->getAverageBytes() / 1024, 2) . " §7kB/s" . "\n";
        $str .= "§fNetwork Download: §6" . round($tracker->getReceive()->getAverageBytes() / 1024, 2) . " §7kB/s" . "\n";
        $str .= "§fThread Count: §6" . Process::getThreadCount() . "\n";
        $str .= "§fMain thread memory: §6" . number_format(round(($mUsage[0] / 1024) / 1024, 2), 2) . " §7MB\n";
        $str .= "§fHeap memory: §6" . number_format(round(($rUsage[0] / 1024) / 1024, 2), 2) . " §7MB\n";
        $str .= "§fTotal memory: §6" . number_format(round(($mUsage[1] / 1024) / 1024, 2), 2) . " §7MB\n";
        $str .= "§fMaximum memory: §6" . number_format(round(($mUsage[2] / 1024) / 1024, 2), 2) . " §7MB\n";

        $this->sendFTMessage($sender, $str);

    }

}