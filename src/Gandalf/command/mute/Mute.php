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

class Mute extends BaseCommand {

	public const CMD_NAME = "mute";

	public function __construct(Main $plugin) {
		parent::__construct($plugin, self::CMD_NAME, "Mute till restart");
	}

	public function execute(CommandSender $sender, string $commandLabel, array $args) {
		if (!$this->func->permissionCheck($sender, Permissions::getPermission(self::CMD_NAME))) return;
		if ($sender instanceof RconCommandSender) {
			if (!isset($args[2])) {
				$this->sendMessage($sender, "§cUsage: /$commandLabel <player> <your name> <reason>");
				return;
			}
			$staff = $args[1];
			if (!$this->pl->getStaffAPI()->isSoftStaff($staff)) {
				$this->sendMessage($sender, "Staff name not found.");
				return;
			}
			$sliceno = 2;
		} else {
			if (!isset($args[1])) {
				$this->sendMessage($sender, "§cUsage: /$commandLabel <player> <reason>");
				return;
			}
			$staff = $sender->getName();
			$sliceno = 1;
		}
		$playerName = strtolower($args[0]);
		if (!Entry::isPlayerRegistered($playerName)) {
			$this->sendMessage($sender, "§4[Error]§c Player never connected!");
			return;
		}
		if ($playerName == strtolower($sender->getName())) {
			$this->sendMessage($sender, "§4[Error]§c Cannot mute yourself!");
			return;
		}
		if ($this->pl->getStaffAPI()->isSoftStaff($playerName)) {
			$this->sendMessage($sender, "§4[Error]§c> Cannot mute a fellow staff member (not cool)!");
			return;
		}
		if (isset(Main::$mute[$playerName])) {
			$this->sendMessage($sender, "§4[Error]§c Player is already muted!");
			return;
		}
		$spliced = array_slice($args, $sliceno);
		$reason = implode(" ", $spliced);
		$reason = trim($reason, "'");
		$length = strlen($reason);
		if ($length < 3 or $length > 100) {
			$this->sendMessage($sender, "§4[Error]§c> Please write a reason between 3 and 100 letters!");
			return;
		}
		Main::$mute[$playerName] = true;
		$this->sendMessage($sender, "§a$playerName §ehas been muted till restart!");
		$this->pl->sendDiscordMessage("Mute Log", "Muted '$playerName'\nMuted by - $staff\nReason - $reason", Main::LOG_WEBHOOK, "FFFE03");
		Log::record(LogConstants::MUTE, $playerName, $staff, "Muted till Restart for `$reason`");
	}

}