<?php


namespace Gandalf\command\cidban;


use Gandalf\command\BaseCommand;
use Gandalf\command\Permissions;
use Gandalf\data\CIDBan;
use Gandalf\Main;
use pocketmine\command\CommandSender;

class BanCIDList extends BaseCommand {

	public const CMD_NAME = "bancidlist";

	public function __construct(Main $plugin) {
		parent::__construct($plugin, self::CMD_NAME, "CID ban list", "<server>", true, ["bcidlist"]);
	}

	public function execute(CommandSender $sender, string $commandLabel, array $args) {
		if (!$this->func->permissionCheck($sender, Permissions::getPermission(self::CMD_NAME))) return;
		if (!isset($args[0]) or isset($args[1])) {
			$this->sendMessage($sender, "§cUsage: /$commandLabel <server>");
			return;
		}
		CIDBan::sendList($sender, strtolower($args[0]));
	}

}