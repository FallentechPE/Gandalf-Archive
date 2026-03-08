<?php


namespace Gandalf\command\kick;


use Gandalf\command\BaseCommand;
use Gandalf\Main;
use pocketmine\command\CommandSender;

class SKick extends BaseCommand {

	public const CMD_NAME = "skick";

	public function __construct(Main $plugin) {
		parent::__construct($plugin, self::CMD_NAME, "Silently kick a player");
	}

	public function execute(CommandSender $sender, string $commandLabel, array $args) {
		$this->func->kick($sender, $commandLabel, $args, false, true);
	}

}