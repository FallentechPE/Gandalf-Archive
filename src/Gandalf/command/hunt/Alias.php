<?php


namespace Gandalf\command\hunt;

use Gandalf\command\BaseCommand;
use Gandalf\command\Permissions;
use Gandalf\data\Entry;
use Gandalf\event\CommandLoggedEvent;
use Gandalf\Main;
use pmmp\RconServer\RconCommandSender;
use pocketmine\command\CommandSender;

class Alias extends BaseCommand {

	public const CMD_NAME = "alias";

	public function __construct(Main $plugin) {
		parent::__construct($plugin, self::CMD_NAME, "See Alias of a player", "<player>");
	}

	public function execute(CommandSender $sender, string $commandLabel, array $args) {
		if (!$this->func->permissionCheck($sender, Permissions::getPermission(self::CMD_NAME))) return;
		if (!isset($args[0])) {
			$this->sendMessage($sender, "§cUsage: /$commandLabel <player>");
			return;
		}
		$writeToFile = false;
		if (isset($args[1])) {
			if (strtolower($args[1]) === 'force' || strtolower($args[1]) === 'file') $writeToFile = true;
			else {
				$this->sendMessage($sender, "§cUsage: /alias <player>");
				return;
			}
		}
		$playerName = strtolower($args[0]);
		if (!Entry::isPlayerRegistered($playerName)) {
			$this->sendMessage($sender, "§4[Error]§c That player never connected!");
			return;
		}
		if (in_array($playerName, ["infern101", "infernus xox"])) {
			$this->sendMessage($sender, "§4[Error]§c Alias restriction!");
			return;
		}
		if (!Main::isTrusted($sender->getName()) && !$this->pl->getStaffAPI()->isHarderStaff($sender->getName())) {
			if ($this->pl->getStaffAPI()->isSoftStaff($playerName)) {
				$this->sendMessage($sender, "§4[Error]§c Cannot alias staff!");
				return;
			}
		}
		if ($sender instanceof RconCommandSender) $writeToFile = true;
		$ev = new CommandLoggedEvent($sender->getName(), "alias", $commandLabel, "Aliased player $playerName");
		$ev->call();
		$this->func->sendAsyncAlias($sender, $playerName, $writeToFile);
	}

}