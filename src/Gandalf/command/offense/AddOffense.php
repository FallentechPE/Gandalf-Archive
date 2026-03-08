<?php


namespace Gandalf\command\offense;


use Gandalf\command\BaseCommand;
use Gandalf\command\Permissions;
use Gandalf\data\Entry;
use Gandalf\data\Log;
use Gandalf\LogConstants;
use Gandalf\Main;
use pmmp\RconServer\RconCommandSender;
use pocketmine\command\CommandSender;

class AddOffense extends BaseCommand
{

    public const CMD_NAME = "addoffense";

    public function __construct(Main $plugin)
    {
        parent::__construct($plugin, self::CMD_NAME, 'Add an offense', '<player>');
    }

    public function execute(CommandSender $sender, string $commandLabel, array $args)
    {
        if (!$this->func->permissionCheck($sender, Permissions::getPermission(self::CMD_NAME))) return;
        if ($sender instanceof RconCommandSender) {
            if (!isset($args[1]) or isset($args[2])) {
                $this->sendMessage($sender, "§cUsage: /addoffense <player> <your name>");
                return;
            }
            $staff = $args[1];
            if (!$this->pl->getStaffAPI()->isSoftStaff($staff)) {
                $this->sendMessage($sender, "Staff name not found.");
                return;
            }
        } else {
            if (!isset($args[0]) or isset($args[1])) {
                $this->sendMessage($sender, "§cUsage: /addoffense <player>");
                return;
            }
            $staff = $sender->getName();
        }
        $playerName = strtolower($args[0]);
        if (!Entry::isPlayerRegistered($playerName)) {
            $this->sendMessage($sender, "§4[Error]§c That player never connected!");
            return;
        }
        $offcount = \Gandalf\data\Offense::add($playerName, 1);
        Log::record(LogConstants::OFFENSE, $playerName, $staff, "Offense was manually added by $staff! Changed to - $offcount");
        $this->sendMessage($sender, "§eAdded 1 offense to the player. Player has §7$offcount §eoffenses now.");
        $this->pl->sendDiscordMessage("Offense Reporter!", "Added an offense to '$playerName'\nAdded by - $staff\nOffenses now - " . $offcount, Main::LOG_WEBHOOK, \Gandalf\data\Offense::HEX);
    }

}