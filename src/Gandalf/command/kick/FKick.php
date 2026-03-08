<?php


namespace Gandalf\command\kick;


use Gandalf\command\BaseCommand;
use Gandalf\Main;
use pocketmine\command\CommandSender;

class FKick extends BaseCommand {

	public const CMD_NAME = "fkick";

	public function __construct(Main $plugin) {
		parent::__construct($plugin, self::CMD_NAME, "Kick a player till next restart");
	}

	public function execute(CommandSender $sender, string $commandLabel, array $args) {
		$this->func->kick($sender, $commandLabel, $args, true, false);
	}

}