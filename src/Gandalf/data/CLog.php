<?php

namespace Gandalf\data;

use Gandalf\Main;
use Gandalf\Utils;
use pocketmine\command\CommandSender;
use pocketmine\utils\TextFormat;

class CLog {

	public static function record(string $player, string $command, string $message, string $extra): void {
		MySQL::ping();
		$time = (string)time();
		$stmt = MySQL::$db->prepare("INSERT INTO commandlogs (player, command, message, extra, stamp, server) VALUES (?, ?, ?, ?, ?, ?)");
		if ($stmt === false) echo MySQL::$db->error;
		$stmt->bind_param("ssssss", $player, $command, $message, $extra, $time, Main::$servername);
		$stmt->execute();
		$stmt->close();
	}

	public static function getAll(): array {
		MySQL::ping();
		$query = MySQL::$db->query("SELECT * FROM commandlogs;");
		return $query->fetch_all(MYSQLI_ASSOC);
	}

	public static function getUniqueValues(string $column): array {
		MySQL::ping();
		$query = MySQL::$db->query("SELECT DISTINCT $column FROM commandlogs;");
		return array_map("current", $query->fetch_all(MYSQLI_ASSOC));
	}

	public static function sendPage(CommandSender $sender, array $all, int $page): void {
		if (($spliced = Utils::getSplicedArray($all, $page, 8)) === null) {
			$sender->sendMessage("§4[Error]§e That page cannot be found.");
			return;
		}
		[$pages, $array] = $spliced;
		$str = TextFormat::DARK_GREEN . "-----------" . TextFormat::BOLD . TextFormat::AQUA . " [" . TextFormat::GREEN . "Command Logs §7$page/$pages" . TextFormat::AQUA . "] " . TextFormat::RESET . TextFormat::DARK_GREEN . "-----------\n";
		foreach ($array as $name => $data) {
			$str .= "§fCL#{$data['id']} §a{$data['command']} §2Player: §7{$data['player']} §2Server: §7{$data['server']} §a'{$data['message']}' §a'{$data['extra']}' §2Date: §7" . date("Y-m-d", $data['stamp']) . "\n";
		}
		$sender->sendMessage($str);
	}
}