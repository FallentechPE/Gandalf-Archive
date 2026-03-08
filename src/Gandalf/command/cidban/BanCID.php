<?php


namespace Gandalf\command\cidban;


use Gandalf\command\BaseCommand;
use Gandalf\Main;
use pocketmine\command\CommandSender;

class BanCID extends BaseCommand {

	public const CMD_NAME = "bancid";

	public function __construct(Main $plugin) {
		parent::__construct($plugin, self::CMD_NAME, 'Perm Ban a player with CID', '<player> <reason>', true, ['bcid']);
	}

	public function execute(CommandSender $sender, string $commandLabel, array $args) {
		$this->func->cidban($sender, $commandLabel, $args);
	}

}