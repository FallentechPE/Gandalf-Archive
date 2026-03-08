<?php


namespace Gandalf\command\hunt;


use Gandalf\command\BaseCommand;
use Gandalf\command\Permissions;
use Gandalf\event\CommandLoggedEvent;
use Gandalf\Main;
use pmmp\RconServer\RconCommandSender;
use pocketmine\command\CommandSender;

class DefSkin extends BaseCommand {

	public const CMD_NAME = "defskin";

	public function __construct(Main $plugin) {
		parent::__construct($plugin, self::CMD_NAME, "Give default skin to player");
	}

	public function execute(CommandSender $sender, string $commandLabel, array $args) {
		if (!$this->func->permissionCheck($sender, Permissions::getPermission(self::CMD_NAME))) return;
		if ($sender instanceof RconCommandSender) {
			if (!isset($args[2]) or isset($args[3])) {
				$this->sendMessage($sender, "§cUsage: /$commandLabel <force = yes | no> <player> <your name>");
				return;
			}
			$staff = $args[2];
			if (!$this->pl->getStaffAPI()->isSoftStaff($staff)) {
				$this->sendMessage($sender, "Staff name not found.");
				return;
			}
		} else {
			if (!isset($args[1]) or isset($args[2])) {
				$this->sendMessage($sender, "§cUsage: /$commandLabel <force = yes | no> <player>");
				return;
			}
			$staff = $sender->getName();
		}
		$flag = strtolower($args[0]);
		if ($flag != "yes" && $flag != "no") {
			$this->sendMessage($sender, "§c> Usage: /$commandLabel <force = yes | no> <player>");
			return;
		}

		$this->func->forceDefaultSkin($sender, $args[1], $staff, $flag);
		$ev = new CommandLoggedEvent($sender->getName(), "defskin", $commandLabel, "Used on $args[1]");
		$ev->call();
	}

}