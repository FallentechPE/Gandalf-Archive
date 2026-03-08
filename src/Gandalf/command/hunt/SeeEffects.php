<?php


namespace Gandalf\command\hunt;


use Gandalf\command\BaseCommand;
use Gandalf\command\Permissions;
use Gandalf\event\CommandLoggedEvent;
use Gandalf\Main;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;

class SeeEffects extends BaseCommand {

	public const CMD_NAME = "seeeffects";

	public function __construct(Main $plugin) {
		parent::__construct($plugin, self::CMD_NAME, "See effects of a player", "<player>", true, ["se"]);
	}

	public function execute(CommandSender $sender, string $commandLabel, array $args) {
		if (!$this->func->permissionCheck($sender, Permissions::getPermission(self::CMD_NAME))) return;
		if (!isset($args[0])) {
			$this->sendMessage($sender, "§c> Usage: /$commandLabel <player>");
			return;
		}
		$this->func->seeEffects($sender, $args[0]);
		$player = $this->pl->getServer()->getPlayerByPrefix($args[0]);
		if (!$player instanceof Player) {
			$this->sendMessage($sender, "§4[Error]§c Player not online!");
			return;
		}
		$player = $player->getName();
		$ev = new CommandLoggedEvent($sender->getName(), "seeeffects", $commandLabel, "Used on $player");
		$ev->call();
	}

}