<?php


namespace Gandalf\command\hunt;


use Gandalf\command\BaseCommand;
use Gandalf\command\Permissions;
use Gandalf\Main;
use pmmp\RconServer\RconCommandSender;
use pocketmine\command\CommandSender;

class Freeze extends BaseCommand {

	public const CMD_NAME = "freeze";

	public function __construct(Main $plugin) {
		parent::__construct($plugin, self::CMD_NAME, "Freeze a player toggle");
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

		$this->func->freezePlayer($sender, $args[0], $staff);

	}

}