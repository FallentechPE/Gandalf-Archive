<?php


namespace Gandalf\command\ipban;


use Gandalf\command\BaseCommand;
use Gandalf\Main;
use pocketmine\command\CommandSender;

class BanIP extends BaseCommand {

	public const CMD_NAME = "banip";

	public function __construct(Main $plugin) {
		parent::__construct($plugin, self::CMD_NAME, 'IP Ban a player', '<player> <reason>', true, ['bip']);
	}

	public function execute(CommandSender $sender, string $commandLabel, array $args) {
		$this->func->ipban($sender, $commandLabel, $args);
	}

}