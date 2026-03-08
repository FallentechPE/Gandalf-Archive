<?php


namespace Gandalf\command\cidban;


use Gandalf\command\BaseCommand;
use Gandalf\Main;
use pocketmine\command\CommandSender;

class SEBanCID extends BaseCommand {

	public const CMD_NAME = "sebancid";

	public function __construct(Main $plugin) {
		parent::__construct($plugin, self::CMD_NAME, "Silently Edit Perm ban of an account", "<player> <reason>");
	}

	public function execute(CommandSender $sender, string $commandLabel, array $args) {
		$this->func->cidban($sender, $commandLabel, $args, true, true);
	}

}