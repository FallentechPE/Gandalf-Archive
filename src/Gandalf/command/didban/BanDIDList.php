<?php


namespace Gandalf\command\didban;


use Gandalf\command\BaseCommand;
use Gandalf\command\Permissions;
use Gandalf\data\DIDBan;
use Gandalf\Main;
use pocketmine\command\CommandSender;

class BanDIDList extends BaseCommand {

	public const CMD_NAME = "bandidlist";

	public function __construct(Main $plugin) {
		parent::__construct($plugin, self::CMD_NAME, "DID ban list", "<server>", true, ["bdidlist"]);
	}

	public function execute(CommandSender $sender, string $commandLabel, array $args) {
		if (!$this->func->permissionCheck($sender, Permissions::getPermission(self::CMD_NAME))) return;
		if (!isset($args[0]) or isset($args[1])) {
			$this->sendMessage($sender, "§cUsage: /$commandLabel <server>");
			return;
		}
		DIDBan::sendList($sender, strtolower($args[0]));
	}

}