<?php


namespace Gandalf\command\didban;


use Gandalf\command\BaseCommand;
use Gandalf\Main;
use pocketmine\command\CommandSender;

class SBanDID extends BaseCommand {

	public const CMD_NAME = "sbandid";

	public function __construct(Main $plugin) {
		parent::__construct($plugin, self::CMD_NAME, "Silent DID Ban", "<player> <reason>");
	}

	public function execute(CommandSender $sender, string $commandLabel, array $args) {
		$this->func->didban($sender, $commandLabel, $args, true);
	}

}