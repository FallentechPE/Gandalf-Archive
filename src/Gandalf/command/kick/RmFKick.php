<?php


namespace Gandalf\command\kick;


use Gandalf\command\BaseCommand;
use Gandalf\command\Permissions;
use Gandalf\data\Log;
use Gandalf\LogConstants;
use Gandalf\Main;
use pmmp\RconServer\RconCommandSender;
use pocketmine\command\CommandSender;

class RmFKick extends BaseCommand {

	public const CMD_NAME = "rmfkick";


	public function __construct(Main $plugin) {
		parent::__construct($plugin, self::CMD_NAME, "Remove force kick set");
	}

	public function execute(CommandSender $sender, string $commandLabel, array $args) {
		if (!$this->func->permissionCheck($sender, Permissions::getPermission(self::CMD_NAME))) return;
		if ($sender instanceof RconCommandSender) {
			if (!isset($args[1]) or isset($args[2])) {
				$this->sendMessage($sender, "§cUsage: /$commandLabel <player> <your name>");
				return;
			}
			$staff = $args[1];
			if (!$this->pl->getStaffAPI()->isSoftStaff($staff)) {
				$this->sendMessage($sender, "Staff name not found.");
				return;
			}
		} else {
			if (!isset($args[0]) or isset($args[1])) {
				$this->sendMessage($sender, "§cUsage: /$commandLabel <player>");
				return;
			}
			$staff = $sender->getName();
		}
		$playerName = strtolower($args[0]);
		if (!isset($this->pl->fkicks[$playerName])) {
			$this->sendMessage($sender, "§4[Error]§c> $playerName isnt forced kicked!");
			return;
		}
		unset($this->pl->fkicks[$playerName]);
		Log::record(LogConstants::KICK, $playerName, $staff, "Force kick was removed");
		$this->sendMessage($sender, "§6Force kick for §a$playerName §6successfully removed!");
	}

}