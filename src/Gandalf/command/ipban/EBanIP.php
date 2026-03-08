<?php


namespace Gandalf\command\ipban;


use Gandalf\command\BaseCommand;
use Gandalf\Main;
use pocketmine\command\CommandSender;

class EBanIP extends BaseCommand {

	public const CMD_NAME = "ebanip";

	public function __construct(Main $plugin) {
		parent::__construct($plugin, self::CMD_NAME, "Edit IP ban of an account", "<player> <reason>");
	}

	public function execute(CommandSender $sender, string $commandLabel, array $args) {
		$this->func->ipban($sender, $commandLabel, $args, false, true);
	}

}