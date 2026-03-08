<?php


namespace Gandalf\command;


use Gandalf\Main;
use pmmp\RconServer\RconCommandSender;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;

class StaffList extends BaseCommand
{

    public const CMD_NAME = "stafflist";

    public function __construct(Main $plugin)
    {
        parent::__construct($plugin, self::CMD_NAME, "List of staff currently online", "", true, ["sl"]);
    }

    public function execute(CommandSender $sender, string $commandLabel, array $args)
    {
        if (!$this->func->permissionCheck($sender, Permissions::getPermission(self::CMD_NAME), true)) return;
        if (isset($args[0])) {
            $this->sendMessage($sender, "§cUsage: /$commandLabel");
            return;
        }
        if ($sender instanceof RconCommandSender) {
            $this->sendMessage($sender, "Use ^sl for the complete Staff list on Discord.");
            return;
        }
        $playerNames = array_map(function (Player $player) {
            if (isset($this->pl->disguise[$player->getName()])) {
                return $player->getName() . "§f[D: §7{$player->getDisplayName()}§f]";
            } else   return $player->getName();
        }, array_filter($sender->getServer()->getOnlinePlayers(), function (Player $player) use ($sender) {
            return $player->isOnline() and ($this->pl->getStaffAPI()->isStaffTier($player->getName(), 2) or $player->hasPermission("core.staff"));
        }));
        $sender->sendMessage("§fThere are " . count($playerNames) . " §aStaff/Trainees §fonline");
        $sender->sendMessage(implode(", ", $playerNames));
    }

}