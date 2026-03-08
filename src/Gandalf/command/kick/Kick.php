<?php


namespace Gandalf\command\kick;


use Gandalf\command\BaseCommand;
use Gandalf\Main;
use pocketmine\command\CommandSender;

class Kick extends BaseCommand {

	public const CMD_NAME = "kick";

	public function __construct(Main $plugin) {
		parent::__construct($plugin, self::CMD_NAME, "Kick player from server", "<player> <reason>");
	}

	public function execute(CommandSender $sender, string $commandLabel, array $args) {
		$this->func->kick($sender, $commandLabel, $args, false, false);
	}

}