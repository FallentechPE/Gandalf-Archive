<?php


namespace Gandalf\command\op;


use Gandalf\command\BaseCommand;
use Gandalf\event\CommandLoggedEvent;
use Gandalf\Main;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;

class GiveOP extends BaseCommand {

	public function __construct(Main $plugin) {
		parent::__construct($plugin, "giveop", "Give op");
	}

	public function execute(CommandSender $sender, string $commandLabel, array $args): void {
		if ($sender instanceof Player && !Main::isTrusted($sender->getName())) {
			$this->sendMessage($sender, "§4[Error]§c No permission");
			return;
		}
		if (!isset($args[0]) or isset($args[1])) {
			$this->sendMessage($sender, "§cUsage: /giveop <player>");
			return;
		}
		$playerName = strtolower($args[0]);
		if (!Player::isValidUserName($playerName)) {
			$this->sendMessage($sender, "§4[Error]§c Invalid username specified!");
			return;
		}
		$player = $this->pl->getServer()->getOfflinePlayer($playerName);
		if ($this->plugin->isInOpList($player->getName())) {
			$this->sendMessage($sender, "§a$playerName §cis already opped!");
			return;
		}
		$this->sendMessage($sender, "§a$playerName §eis now op!");
		if ($player instanceof Player) {
			$player->sendMessage("§7You are now op!");
		}
		$this->plugin->setOp($player->getName(), true);
		$ev = new CommandLoggedEvent($sender->getName(), "giveop", $commandLabel, "Opped to $playerName");
		$ev->call();
	}

}