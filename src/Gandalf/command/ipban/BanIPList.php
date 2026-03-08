<?php


namespace Gandalf\command\ipban;


use Gandalf\command\BaseCommand;
use Gandalf\command\Permissions;
use Gandalf\data\IPBan;
use Gandalf\Main;
use pocketmine\command\CommandSender;

class BanIPList extends BaseCommand {

	public const CMD_NAME = "baniplist";

	public function __construct(Main $plugin) {
		parent::__construct($plugin, self::CMD_NAME, "IP ban list", "<server>", true, ["biplist"]);
	}

	public function execute(CommandSender $sender, string $commandLabel, array $args) {
		if (!$this->func->permissionCheck($sender, Permissions::getPermission(self::CMD_NAME))) return;
		if (!isset($args[0]) or isset($args[1])) {
			$this->sendMessage($sender, "§cUsage: /$commandLabel <server>");
			return;
		}
		IPBan::sendList($sender, strtolower($args[0]));
	}

}