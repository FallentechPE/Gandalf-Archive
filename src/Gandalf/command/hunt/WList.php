<?php


namespace Gandalf\command\hunt;


use Gandalf\command\BaseCommand;
use Gandalf\command\Permissions;
use Gandalf\Main;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;

class WList extends BaseCommand {

	public const CMD_NAME = "wlist";

	public function __construct(Main $plugin) {
		parent::__construct($plugin, self::CMD_NAME, "Players in World list");
	}

	public function execute(CommandSender $sender, string $commandLabel, array $args): void {
		if (!$this->func->permissionCheck($sender, Permissions::getPermission(self::CMD_NAME))) return;
		if (isset($args[1])) {
			$this->sendMessage($sender, "§cUsage: /$commandLabel [world]");
			return;
		}
		if (isset($args[0])) {
			$worldName = $args[0];
			if (($world = $this->pl->getServer()->getWorldManager()->getWorldByName($worldName)) === null) {
				$this->sendMessage($sender, "§4[Error]§c World not found on the server. Case-sensitive");
				return;
			}
		} else {
			if (!$sender instanceof Player) {
				$this->sendUsage($sender, $commandLabel);
				return;
			} else $world = $sender->getWorld();
		}
		$playerNames = array_map(function(Player $player) {
			return $player->getName();
		}, $world->getPlayers());
		$sender->sendMessage("§fThere are " . count($playerNames) . " players in `{$world->getDisplayName()}` world");
		$sender->sendMessage(implode(", ", $playerNames));
	}

}