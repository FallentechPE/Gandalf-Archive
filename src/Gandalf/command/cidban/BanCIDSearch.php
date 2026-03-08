<?php


namespace Gandalf\command\cidban;


use Gandalf\command\BaseCommand;
use Gandalf\command\Permissions;
use Gandalf\data\CIDBan;
use Gandalf\Main;
use pocketmine\command\CommandSender;

class BanCIDSearch extends BaseCommand {

	public const CMD_NAME = "bancidsearch";

	public function __construct(Main $plugin) {
		parent::__construct($plugin, self::CMD_NAME, "Search Perm Ban Status", "<player>", true, ["bcidsearch"]);
	}

	public function execute(CommandSender $sender, string $commandLabel, array $args) {
		if (!$this->func->permissionCheck($sender, Permissions::getPermission(self::CMD_NAME))) return;
		if (!isset($args[0]) or isset($args[1])) {
			$this->sendMessage($sender, "§cUsage: /$commandLabel <player>");
			return;
		}
		$playerName = strtolower($args[0]);
		if (($data = CIDBan::getByName($playerName)) !== null) {
			$this->sendMessage($sender, "§e$playerName §6is CID banned! §6CIDBan ID: #§7{$data['id']} §6CID - §e{$data['cid']} §6Reason - §e{$data['reason']} §6by §e{$data['realbanner']} §6on server §e{$data['server']}!");
			return;
		}
		$this->sendMessage($sender, "§4[Error]§c> $playerName isnt CID Banned!");
	}

}