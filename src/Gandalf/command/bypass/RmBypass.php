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

class RmBypass extends BaseCommand {

	public const CMD_NAME = "rmbypass";

	public function __construct(Main $plugin) {
		parent::__construct($plugin, self::CMD_NAME, "Remove a bypass", "<player>");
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
		if (($data = Proxy::canBypass($playerName)) === null) {
			$this->sendMessage($sender, "§4[Error]§c> That Player is not in the list to remove.");
			return;
		}
		Proxy::remove($playerName);
		Log::record(LogConstants::RMBYPASS, $data['player'], $staff, "Bypass #{$data['id']} was removed by $staff!", $data['id']);
		$this->sendMessage($sender, "Removed Bypass for player §a{$data['player']}.");
		$this->pl->sendDiscordMessage(Proxy::getDiscordTitle(), Proxy::getRmDiscordMessage($data, $staff), Main::LOG_WEBHOOK, Proxy::HEX);

	}

}