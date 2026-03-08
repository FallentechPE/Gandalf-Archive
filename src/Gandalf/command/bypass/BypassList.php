<?php


namespace Gandalf\command\bypass;


use Gandalf\command\BaseCommand;
use Gandalf\command\Permissions;
use Gandalf\data\Proxy;
use Gandalf\Main;
use pocketmine\command\CommandSender;

class BypassList extends BaseCommand {

	public const CMD_NAME = "bypasslist";

	public function __construct(Main $plugin) {
		parent::__construct($plugin, self::CMD_NAME, 'Get Bypass list');
	}

	public function execute(CommandSender $sender, string $commandLabel, array $args) {
		if (!$this->func->permissionCheck($sender, Permissions::getPermission(self::CMD_NAME))) return;
		if (isset($args[0])) {
			$this->sendMessage($sender, "§cUsage: /$commandLabel");
			return;
		}
		Proxy::sendList($sender);
	}

}