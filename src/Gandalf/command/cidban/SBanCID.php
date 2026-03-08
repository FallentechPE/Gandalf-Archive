<?php


namespace Gandalf\command\cidban;


use Gandalf\command\BaseCommand;
use Gandalf\Main;
use pocketmine\command\CommandSender;

class SBanCID extends BaseCommand {

	public const CMD_NAME = "sbancid";

	public function __construct(Main $plugin) {
		parent::__construct($plugin, self::CMD_NAME, "Silent CID Ban", "<player> <reason>");
	}

	public function execute(CommandSender $sender, string $commandLabel, array $args) {
		$this->func->cidban($sender, $commandLabel, $args, true);
	}

}