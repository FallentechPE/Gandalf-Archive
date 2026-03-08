<?php


namespace Gandalf\command\ipban;


use Gandalf\command\BaseCommand;
use Gandalf\Main;
use pocketmine\command\CommandSender;

class SBanIP extends BaseCommand {

	public const CMD_NAME = "sbanip";

	public function __construct(Main $plugin) {
		parent::__construct($plugin, self::CMD_NAME, "Silent IP Ban", "<player> <reason>");
	}

	public function execute(CommandSender $sender, string $commandLabel, array $args) {
		$this->func->ipban($sender, $commandLabel, $args, true);
	}

}