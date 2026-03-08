<?php


namespace Gandalf\command\bypass;


use Gandalf\command\BaseCommand;
use Gandalf\command\Permissions;
use Gandalf\data\Log;
use Gandalf\data\Proxy;
use Gandalf\LogConstants;
use Gandalf\Main;
use pmmp\RconServer\RconCommandSender;
use pocketmine\command\CommandSender;

class Bypass extends BaseCommand {

	public const CMD_NAME = "bypass";

	public function __construct(Main $plugin) {
		parent::__construct($plugin, self::CMD_NAME, "Add to Proxy bypass list", "<player> <reason>", true, ['addbypass']);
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
		if (Proxy::canBypass($playerName)) {
			$this->sendMessage($sender, "§4[Error]§c> That Player is already in the list");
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
		$data = ["player" => $playerName, "reason" => $reason, "staff" => $staff];
		$id = Proxy::addBypass($data);
		Log::record(LogConstants::BYPASS, $playerName, $staff, "Bypass #$id was added for `$reason`", $id);

		$this->pl->sendDiscordMessage(Proxy::getDiscordTitle(), Proxy::getDiscordMessage($data), Main::LOG_WEBHOOK, Proxy::HEX);
		$this->sendMessage($sender, "Successfully added §a$playerName §6to Proxy Check Bypass list for reason §f`$reason`!");

	}

}