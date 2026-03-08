<?php


namespace Gandalf\data;


use Gandalf\LogConstants;
use Gandalf\Main;
use Gandalf\Utils;
use mysqli;
use pocketmine\command\CommandSender;
use pocketmine\utils\TextFormat;

class Log {

	public static function record(string $type, string $player, string $staff, string $message, int $fid = 0): void {
		MySQL::ping();
		$time = (string)time();
		$stmt = MySQL::$db->prepare("INSERT INTO logs (player, staff, logtype, message, stamp, fid, server) VALUES (?, ?, ?, ?, ?, ?, ?)");
		if ($stmt === false) echo MySQL::$db->error;
		$stmt->bind_param("sssssis", $player, $staff, $type, $message, $time, $fid, Main::$servername);
		$stmt->execute();
		$stmt->close();
	}

	public static function nameChange(mysqli $db, string $old, string $new): void {
		$staff = "CONSOLE";
		$msg = "`$old` username changed to `$new`";
		$type = LogConstants::NAMECHANGE;
		$server = "lobby";
		$stmt = $db->prepare("INSERT INTO logs (player, staff, logtype, message, stamp, fid, server) VALUES (?, ?, ?, ?, UNIX_TIMESTAMP(), 0, ?)");
		$stmt->bind_param("sssss", $new, $staff, $type, $msg, $server);
		$stmt->execute();
		$stmt = $db->prepare("INSERT INTO logs (player, staff, logtype, message, stamp, fid, server) VALUES (?, ?, ?, ?, UNIX_TIMESTAMP(), 0, ?)");
		$stmt->bind_param("sssss", $old, $staff, $type, $msg, $server);
		$stmt->execute();

	}

	public static function getAll(): array {
		MySQL::ping();
		$query = MySQL::$db->query("SELECT * FROM logs;");
		return $query->fetch_all(MYSQLI_ASSOC);
	}

	public static function getUniqueValues(string $column): array {
		MySQL::ping();
		$query = MySQL::$db->query("SELECT DISTINCT $column FROM logs;");
		return array_map("current", $query->fetch_all(MYSQLI_ASSOC));
	}

	public static function sendPage(CommandSender $sender, array $all, int $page): void {
		if (($spliced = Utils::getSplicedArray($all, $page, 8)) === null) {
			$sender->sendMessage("§4[Error]§e That page cannot be found.");
			return;
		}
		list($pages, $array) = $spliced;
		$str = TextFormat::DARK_GREEN . "-----------" . TextFormat::BOLD . TextFormat::AQUA . " [" . TextFormat::GREEN . "Mod Logs §7$page/$pages" . TextFormat::AQUA . "] " . TextFormat::RESET . TextFormat::DARK_GREEN . "-----------\n";
		foreach ($array as $name => $data) {
			$str .= "§fL#{$data['id']} §a{$data['logtype']} §2Player: §7{$data['player']} §2Staff: §7{$data['staff']} §2Server: §7{$data['server']} §a'{$data['message']}' §2Date: §7" . date("Y-m-d", $data['stamp']) . "\n";
		}
		$sender->sendMessage($str);
	}

}