<?php


namespace Gandalf\command\hunt;


use Gandalf\command\BaseCommand;
use Gandalf\data\Entry;
use Gandalf\Main;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;

class Browse extends BaseCommand {

	public function __construct(Main $plugin) {
		parent::__construct($plugin, "browse", "Browse usernames");
	}

	public function execute(CommandSender $sender, string $commandLabel, array $args) {
		if (!isset($args[0]) or isset($args[2])) {
			$this->sendFTMessage($sender, "§cUsage: /$commandLabel <part of username> <page>");
			return;
		}
		$part = $args[0];
		if (strlen($part) < 3) {
			$this->sendFTMessage($sender, "§4[Error]§c> Search string should be more than 2 letters");
			return;
		}
		if (!Player::isValidUserName($part)) {
			$this->sendFTMessage($sender, "§4[Error]§c> Invalid username part provided");
			return;
		}
		if (!isset($args[1])) $page = 1;
		else {
			if (!is_int((int)$args[1]) or $args[1] < 1) {
				$this->sendFTMessage($sender, "§4[Error]§e That page cannot be found.");
				return;
			} else    $page = (int)$args[1];
		}
		Entry::sendBrowsePage($sender, $part, $page);

	}

}