<?php


namespace Gandalf\command\kick;


use Gandalf\command\BaseCommand;
use Gandalf\Main;
use pocketmine\command\CommandSender;

class SFKick extends BaseCommand {

	public const CMD_NAME = "sfkick";

	public function __construct(Main $plugin) {
		parent::__construct($plugin, self::CMD_NAME, "Silently Force Kick a player");
	}

	public function execute(CommandSender $sender, string $commandLabel, array $args) {
		$this->func->kick($sender, $commandLabel, $args, true, true);
	}

}