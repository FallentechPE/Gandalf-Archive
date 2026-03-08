<?php


namespace Gandalf\command\didban;


use Gandalf\command\BaseCommand;
use Gandalf\command\Permissions;
use Gandalf\data\DIDBan;
use Gandalf\Main;
use pocketmine\command\CommandSender;

class BanDIDSearch extends BaseCommand {

	public const CMD_NAME = "bandidsearch";

	public function __construct(Main $plugin) {
		parent::__construct($plugin, self::CMD_NAME, "Search Perm Ban Status", "<player>", true, ["bdidsearch"]);
	}

	public function execute(CommandSender $sender, string $commandLabel, array $args) {
		if (!$this->func->permissionCheck($sender, Permissions::getPermission(self::CMD_NAME))) return;
		if (!isset($args[0]) or isset($args[1])) {
			$this->sendMessage($sender, "§cUsage: /$commandLabel <player>");
			return;
		}
		$playerName = strtolower($args[0]);
		if (($data = DIDBan::getByName($playerName)) !== null) {
			$this->sendMessage($sender, "§e$playerName §6is DID banned! §6DIDBan ID: #§7{$data['id']} §6DID - §e{$data['cid']} §6Reason - §e{$data['reason']} §6by §e{$data['realbanner']} §6on server §e{$data['server']}!");
			return;
		}
		$this->sendMessage($sender, "§4[Error]§c> $playerName isnt DID Banned!");
	}

}