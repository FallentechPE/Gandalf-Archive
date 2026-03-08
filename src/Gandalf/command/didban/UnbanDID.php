<?php


namespace Gandalf\command\didban;


use Gandalf\command\BaseCommand;
use Gandalf\Main;
use pocketmine\command\CommandSender;

class UnbanDID extends BaseCommand {

	public const CMD_NAME = "unbandid";

	public function __construct(Main $plugin) {
		parent::__construct($plugin, self::CMD_NAME, "Remove a did ban", "<player> <reason>", true, ["pardondid"]);
	}

	public function execute(CommandSender $sender, string $commandLabel, array $args): void {
		$this->func->undidban($sender, $commandLabel, $args);
	}

}