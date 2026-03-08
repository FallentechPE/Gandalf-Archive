<?php


namespace Gandalf\command\warn;


use Gandalf\command\BaseCommand;
use Gandalf\command\Permissions;
use Gandalf\Main;
use pocketmine\command\CommandSender;

class WarnSearch extends BaseCommand {

	public const CMD_NAME = "warnsearch";

	public function __construct(Main $plugin) {
		parent::__construct($plugin, self::CMD_NAME, 'Search warns of a player');
	}

	public function execute(CommandSender $sender, string $commandLabel, array $args) {
		if (!$this->func->permissionCheck($sender, Permissions::getPermission($commandLabel))) return;
		if (!isset($args[0]) or isset($args[1])) {
			$this->sendMessage($sender, "§cUsage: /$commandLabel <player>");
			return;
		}
		$this->func->sendWarns($sender, $args[0]);
	}

}