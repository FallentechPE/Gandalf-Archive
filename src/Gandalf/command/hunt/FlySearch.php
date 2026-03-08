<?php


namespace Gandalf\command\hunt;


use Gandalf\command\BaseCommand;
use Gandalf\command\Permissions;
use Gandalf\event\CommandLoggedEvent;
use Gandalf\Main;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;

class FlySearch extends BaseCommand {

	public const CMD_NAME = "flysearch";

	public function __construct(Main $plugin) {
		parent::__construct($plugin, self::CMD_NAME, "Search if player has fly access");
	}

	public function execute(CommandSender $sender, string $commandLabel, array $args) {
		if (!$this->func->permissionCheck($sender, Permissions::getPermission(self::CMD_NAME))) return;
		if (!isset($args[0])) {
			$this->sendMessage($sender, "§cUsage: /$commandLabel <player>");
			return;
		}
		$this->func->flySearch($sender, $args[0]);
		$player = $this->pl->getServer()->getPlayerByPrefix($args[0]);
		if (!$player instanceof Player) {
			$this->sendMessage($sender, "§4[Error]§c Player not online!");
			return;
		}
		$player = $player->getName();
		$ev = new CommandLoggedEvent($sender->getName(), "flysearch", $commandLabel, "Used on $player");
		$ev->call();
	}

}