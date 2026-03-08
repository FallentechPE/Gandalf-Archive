<?php


namespace Gandalf\command\hunt;


use Gandalf\command\BaseCommand;
use Gandalf\command\Permissions;
use Gandalf\data\Entry;
use Gandalf\event\CommandLoggedEvent;
use Gandalf\Main;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;

class Glasses extends BaseCommand {

	public const CMD_NAME = "glasses";

	public function __construct(Main $plugin) {
		parent::__construct($plugin, self::CMD_NAME, "Glasses mode", "", true, ["gls", "glass"]);
	}

	public function execute(CommandSender $sender, string $commandLabel, array $args): void {
		if (!$sender instanceof Player) {
			$this->sendMessage($sender, "§4[Error]§c Run this command in-game");
			return;
		}
		if (!$this->func->permissionCheck($sender, Permissions::getPermission(self::CMD_NAME))) return;
		if (isset($args[0])) {
			$playerName = $args[0];
			if (($player = $this->plugin->getServer()->getPlayerByPrefix($playerName)) instanceof Player) {
				$tagged = $player->getName();
			} else {
				if (!Entry::isPlayerRegistered($playerName)) {
					$this->sendMessage($sender, "§4[Error]§c That player never connected!");
					return;
				}
				$tagged = $playerName;
			}
			if (strtolower($sender->getName()) === strtolower($tagged)) {
				$this->sendMessage($sender, "§4[Error]§c Cannot glass yourself!");
				return;
			}
			if ($this->plugin->getStaffAPI()->isSoftStaff($tagged)) {
				$this->sendMessage($sender, "§4[Error]§c Cannot glass Staff!");
				return;
			}
			$this->plugin->getFormfunc()->sendPlayerInfo($sender, $tagged);
			$ev = new CommandLoggedEvent($sender->getName(), "glasses", $commandLabel, "Used on $tagged");
			$ev->call();
			return;
		}
		if (isset($this->pl->glasses[$sender->getName()])) {
			unset($this->pl->glasses[$sender->getName()]);
			$this->sendMessage($sender, "§cYou have left glasses mode!");
		} else {
			$this->pl->glasses[$sender->getName()] = true;
			$this->sendMessage($sender, "§eYou have entered glasses mode!");
		}

	}

}