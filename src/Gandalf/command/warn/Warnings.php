<?php


namespace Gandalf\command\warn;


use Gandalf\command\BaseCommand;
use Gandalf\data\Warning;
use Gandalf\Main;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;

class Warnings extends BaseCommand {

	public function __construct(Main $plugin) {
		parent::__construct($plugin, 'warnings', "Check your warnings");
	}

	public function execute(CommandSender $sender, string $commandLabel, array $args) {
		if (!$sender instanceof Player) {
			$this->sendMessage($sender, "§4[Error]§c Run command in game!");
			return;
		}
		if (isset($args[0])) {
			$this->sendMessage($sender, "§cUsage: /$commandLabel");
			return;
		}
		if (($data = Warning::getWarns($sender->getName())) === null) {
			$this->sendMessage($sender, "§eYou aren't warned once!");
			return;
		}
		$this->sendMessage($sender, "§eYour Warning list -");
		$str = "";
		foreach ($data as $no => $wdata) {
			$id = $no + 1;
			$str .= "§aWarning §c$id. §2Reason - §f`{$wdata['reason']}§f` §2on §f{$wdata['server']} §2at §f" . date("Y-m-d", $wdata['stamp']) . "\n";
		}
		$sender->sendMessage($str);
	}

}