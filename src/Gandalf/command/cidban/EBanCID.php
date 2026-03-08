<?php


namespace Gandalf\command\cidban;


use Gandalf\command\BaseCommand;
use Gandalf\Main;
use pocketmine\command\CommandSender;

class EBanCID extends BaseCommand {

	public const CMD_NAME = "ebancid";

	public function __construct(Main $plugin) {
		parent::__construct($plugin, self::CMD_NAME, "Edit CID ban of an account", "<player> <reason>");
	}

	public function execute(CommandSender $sender, string $commandLabel, array $args) {
		$this->func->cidban($sender, $commandLabel, $args, false, true);
	}

}