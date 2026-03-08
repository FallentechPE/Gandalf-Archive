<?php


namespace Gandalf\command\ipban;


use Gandalf\command\BaseCommand;
use Gandalf\Main;
use pocketmine\command\CommandSender;

class UnbanIP extends BaseCommand {

	public const CMD_NAME = "unbanip";

	public function __construct(Main $plugin) {
		parent::__construct($plugin, self::CMD_NAME, "Remove an IP ban", "<player> <reason>", true, ["pardonip"]);
	}

	public function execute(CommandSender $sender, string $commandLabel, array $args): void {
		$this->func->unipban($sender, $commandLabel, $args);
	}

}