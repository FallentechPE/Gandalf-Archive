<?php


namespace Gandalf\command\mute;


use Gandalf\command\BaseCommand;
use Gandalf\command\Permissions;
use Gandalf\data\Entry;
use Gandalf\data\Log;
use Gandalf\LogConstants;
use Gandalf\Main;
use pmmp\RconServer\RconCommandSender;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;

class Unmute extends BaseCommand {

	public const CMD_NAME = "unmute";

	public function __construct(Main $plugin) {
		parent::__construct($plugin, self::CMD_NAME, "Unmute a player");
	}

	public function execute(CommandSender $sender, string $commandLabel, array $args) {
		if (!$this->func->permissionCheck($sender, Permissions::getPermission(self::CMD_NAME))) return;
		if ($sender instanceof RconCommandSender) {
			if (!isset($args[1]) or isset($args[2])) {
				$this->sendMessage($sender, "§cUsage: /$commandLabel <player> <your name>");
				return;
			}
			$staff = $args[1];
			if (!$this->pl->getStaffAPI()->isSoftStaff($staff)) {
				$this->sendMessage($sender, "Staff name not found.");
				return;
			}
		} else {
			if (!isset($args[0]) or isset($args[1])) {
				$this->sendMessage($sender, "§cUsage: /$commandLabel <player>");
				return;
			}
			$staff = $sender->getName();
		}
		$playerName = strtolower($args[0]);
		if (!Entry::isPlayerRegistered($playerName)) {
			$this->sendMessage($sender, "§4[Error]§c Player never connected!");
			return;
		}
		if (!isset(Main::$mute[$playerName])) {
			$this->sendMessage($sender, "§4[Error]§c Player is not muted!");
			return;
		}
		unset(Main::$mute[$playerName]);
		if (($player = $this->pl->getServer()->getPlayerByPrefix($playerName)) instanceof Player) {
			$this->sendMessage($player, "§eYou were unmuted by a staff member!");
		}
		$this->sendMessage($sender, "§a$playerName §ehas been unmuted!");
		$this->pl->sendDiscordMessage("Mute Log", "Unmuted '$playerName'\nUnmuted by - $staff", Main::LOG_WEBHOOK, "FFFE03");
		Log::record(LogConstants::UNMUTE, $playerName, $staff, "Unmuted");
	}

}