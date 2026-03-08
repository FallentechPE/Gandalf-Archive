<?php


namespace Gandalf\command\op;


use Gandalf\command\BaseCommand;
use Gandalf\event\CommandLoggedEvent;
use Gandalf\Main;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;

class Deop extends BaseCommand {

	public function __construct(Main $plugin) {
		parent::__construct($plugin, "deop", "Deop player");
	}

	public function execute(CommandSender $sender, string $commandLabel, array $args): void {
		if (!$this->plugin->hasOp($sender)) {
			$this->sendMessage($sender, "§4[Error]§c No permission");
			return;
		}
		if (!isset($args[0]) or isset($args[1])) {
			$this->sendMessage($sender, "§6Usage: /deop <player>");
			return;
		}
		$playerName = strtolower($args[0]);
		if (!Player::isValidUserName($playerName)) {
			$this->sendMessage($sender, "§4[Error]§c Invalid username specified!");
			return;
		}
		$player = $sender->getServer()->getOfflinePlayer($playerName);
		if (!$this->plugin->isInOpList($player->getName())) {
			$this->sendMessage($sender, "§a$playerName §cis not opped!");
			return;
		}
		if ($player instanceof Player) {
			$player->sendMessage("§7You are no longer op!");
		}
		$this->plugin->setOp($player->getName(), false);
		$this->sendMessage($sender, "§a$playerName §cdeopped successfully!");
		$ev = new CommandLoggedEvent($sender->getName(), "deop", $commandLabel, "Deopped $playerName");
		$ev->call();
	}

}