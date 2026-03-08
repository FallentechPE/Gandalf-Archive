<?php


namespace Gandalf\command\didban;


use Gandalf\command\BaseCommand;
use Gandalf\Main;
use pocketmine\command\CommandSender;

class EBanDID extends BaseCommand {

	public const CMD_NAME = "ebandid";

	public function __construct(Main $plugin) {
		parent::__construct($plugin, self::CMD_NAME, "Edit DID ban of an account", "<player> <reason>");
	}

	public function execute(CommandSender $sender, string $commandLabel, array $args) {
		$this->func->didban($sender, $commandLabel, $args, false, true);
	}

}