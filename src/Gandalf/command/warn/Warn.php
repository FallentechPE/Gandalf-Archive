<?php


namespace Gandalf\command\warn;


use Gandalf\command\BaseCommand;
use Gandalf\command\Permissions;
use Gandalf\data\Entry;
use Gandalf\data\Log;
use Gandalf\data\Warning;
use Gandalf\LogConstants;
use Gandalf\Main;
use pmmp\RconServer\RconCommandSender;
use pocketmine\command\CommandSender;

class Warn extends BaseCommand {

	public const CMD_NAME = "warn";

	public function __construct(Main $plugin) {
		parent::__construct($plugin, self::CMD_NAME, "Warn a player", "<player> <reason>", true, ['addwarn']);
	}

	public function execute(CommandSender $sender, string $commandLabel, array $args): void {
		if (!$this->func->permissionCheck($sender, Permissions::getPermission(self::CMD_NAME))) return;
		if ($sender instanceof RconCommandSender) {
			if (!isset($args[2])) {
				$this->sendMessage($sender, "§cUsage: /$commandLabel <player> <your name> <reason>");
				return;
			}
			$realstaff = $args[1];
			if (!$this->pl->getStaffAPI()->isSoftStaff($realstaff)) {
				$this->sendMessage($sender, "Staff name not found.");
				return;
			}
			$sliceno = 2;
		} else {
			if (!isset($args[1])) {
				$this->sendMessage($sender, "§cUsage: /$commandLabel <player> <reason>");
				return;
			}
			$realstaff = $sender->getName();
			$sliceno = 1;
		}
		$playerName = strtolower($args[0]);
		if (!Entry::isPlayerRegistered($playerName)) {
			$this->sendMessage($sender, "§4[Error]§c That player never connected!");
			return;
		}

		$spliced = array_slice($args, $sliceno);
		$reason = implode(" ", $spliced);
		$reason = trim($reason, "'");
		$length = strlen($reason);
		if ($length < 5 or $length > 100) {
			$this->sendMessage($sender, "§4[Error]§c> Please write a reason between 5 and 100 letters!");
			return;
		}

		$warns = Warning::getWarns($playerName) ?? [];
		$count = count($warns);
		$data = ["player" => $playerName, "reason" => $reason, "warncount" => ++$count, "staff" => $realstaff];

		$id = Warning::add($data);

		$data['id'] = $id;
		$this->pl->sendDiscordMessage(Warning::getDiscordTitle(), Warning::getDiscordMessage($data), Main::LOG_WEBHOOK, Warning::HEX);

		Log::record(LogConstants::WARNING, $playerName, $realstaff, "Warning #$id was created for `$reason`! New count - $count", $id);

		$this->sendMessage($sender, "§a$playerName §chas been warned for §f`$reason` §aWarning no. - §e$count §a& ID - §e$id");

		if (!$this->pl->islocal && ($player = $this->pl->getServer()->getPlayerExact($playerName)) !== null) {
			$player->sendMessage(Warning::getMessage($data));
		}
	}

}