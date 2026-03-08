<?php


namespace Gandalf\command\didban;


use Gandalf\command\BaseCommand;
use Gandalf\Main;
use pocketmine\command\CommandSender;

class BanDID extends BaseCommand {

	public const CMD_NAME = "bandid";

	public function __construct(Main $plugin) {
		parent::__construct($plugin, self::CMD_NAME, 'Perm Ban a player with DID', '<player> <reason>', true, ['bdid']);
	}

	public function execute(CommandSender $sender, string $commandLabel, array $args) {
		$this->func->didban($sender, $commandLabel, $args);
	}

}