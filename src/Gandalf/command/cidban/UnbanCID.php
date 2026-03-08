<?php


namespace Gandalf\command\cidban;


use Gandalf\command\BaseCommand;
use Gandalf\Main;
use pocketmine\command\CommandSender;

class UnbanCID extends BaseCommand {

	public const CMD_NAME = "unbancid";

	public function __construct(Main $plugin) {
		parent::__construct($plugin, self::CMD_NAME, "Remove a cid ban", "<player> <reason>", true, ["pardoncid"]);
	}

	public function execute(CommandSender $sender, string $commandLabel, array $args): void {
		$this->func->uncidban($sender, $commandLabel, $args);
	}

}