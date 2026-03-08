<?php


namespace Gandalf\command\warn;


use Gandalf\command\BaseCommand;
use Gandalf\command\Permissions;
use Gandalf\data\Log;
use Gandalf\data\Warning;
use Gandalf\LogConstants;
use Gandalf\Main;
use Gandalf\Utils;
use pmmp\RconServer\RconCommandSender;
use pocketmine\command\CommandSender;

class RmWarn extends BaseCommand {

	public const CMD_NAME = "rmwarn";

	public function __construct(Main $plugin) {
		parent::__construct($plugin, self::CMD_NAME, 'Remove a warn', '<warn id>');
	}

	public function execute(CommandSender $sender, string $commandLabel, array $args) {
		if (!$this->func->permissionCheck($sender, Permissions::getPermission(self::CMD_NAME))) return;
		if ($sender instanceof RconCommandSender) {
			if (!isset($args[1]) or isset($args[2])) {
				$this->sendMessage($sender, "§cUsage: /$commandLabel <warn id> <your name>");
				return;
			}
			$realstaff = $args[1];
			if (!$this->pl->getStaffAPI()->isSoftStaff($realstaff)) {
				$this->sendMessage($sender, "Staff name not found.");
				return;
			}
		} else {
			if (!isset($args[0]) or isset($args[1])) {
				$this->sendMessage($sender, "§cUsage: /$commandLabel <warn id>");
				return;
			}
			$realstaff = $sender->getName();
		}
		if (($wid = Utils::numValidate($args[0])) === null) {
			$this->sendMessage($sender, "§4[Error]§c> Warning ID specified is invalid.");
			return;
		}
		if (($data = Warning::get($wid)) === null) {
			$this->sendMessage($sender, "§4[Error]§c> Warning $wid not found or expired.");
			return;
		}
		Warning::remove($wid);
		$warns = Warning::getWarns($data['player']) ?? [];
		$count = count($warns);
		$data['count'] = $count;
		Log::record(LogConstants::RMWARNING, $data['player'], $realstaff, "Warning #$wid was removed by $realstaff! New count - $count", $wid);
		$this->sendMessage($sender, "§eRemoved Warning #$wid. §2Player - §f{$data['player']}. §2New warn count of player - §f$count");
		$this->pl->sendDiscordMessage(Warning::getDiscordTitle(), Warning::getRmDiscordMessage($data, $realstaff), Main::LOG_WEBHOOK, Warning::HEX);

	}


}