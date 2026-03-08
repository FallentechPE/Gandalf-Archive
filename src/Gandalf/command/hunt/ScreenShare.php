<?php

namespace Gandalf\command\hunt;

use Gandalf\command\BaseCommand;
use Gandalf\command\Permissions;
use Gandalf\Main;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;
use pocketmine\utils\TextFormat;

class ScreenShare extends BaseCommand {

	public const CMD_NAME = "screenshare";

	public function __construct(Main $plugin) {
		parent::__construct($plugin, self::CMD_NAME, "Send someone to spawn, freeze, then auto send a screenshare request", "", true, ["ss"]);
	}

	public function execute(CommandSender $sender, string $commandLabel, array $args) {
		if (!$this->func->permissionCheck($sender, Permissions::getPermission(self::CMD_NAME))) return;


		if (!isset($args[0]) or isset($args[1])) {
			$this->sendMessage($sender, "§cUsage: /$commandLabel <player>");
			return;
		}
		$staff = $sender->getName();

		$player = $this->pl->getServer()->getPlayerByPrefix($args[0]);
		if (!$player instanceof Player) {
			$this->sendMessage($sender, "§4[Error]§c Player not online!");
			return;
		}
		$this->func->teleportToSpawn($sender, $args[0]);
		$this->func->freezePlayer($sender, $args[0], $staff);
		$this->pl->getServer()->broadcastMessage(TextFormat::RED . "! ! ! ! ALERT ! ! ! !\n" . TextFormat::GREEN . "You are being requested to screenshare by the Staff $staff. You have 3 minutes to open a screenshare ticket in #support of discord.gg/ftech. Failure to do so will lead to a ban. Under no circumstances you should leave in game or else u will be banned. Follow the instructions given by staff.\n" . TextFormat::RED . "! ! ! ! ALERT ! ! ! !\n", [$player]);
	}

}
