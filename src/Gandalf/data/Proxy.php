<?php


namespace Gandalf\data;


use Gandalf\Main;
use mysqli;
use pocketmine\command\CommandSender;
use pocketmine\utils\TextFormat;

class Proxy {

	public const HEX = "58FF03";

	public static function canBypass(string $name): ?array {
		MySQL::ping();
		$stmt = MySQL::$db->prepare("SELECT * FROM bypass WHERE player=?;");
		if ($stmt === false) echo MySQL::$db->error;
		$stmt->bind_param("s", $name);
		$stmt->execute();
		$res = $stmt->get_result();
		$stmt->close();
		return $res->num_rows === 0 ? null : $res->fetch_assoc();
	}

	public static function loginBypass(mysqli $db, string $name): ?array {
		$stmt = $db->prepare("SELECT * FROM bypass WHERE player=?;");
		if ($stmt === false) echo $db->error;
		$stmt->bind_param("s", $name);
		$stmt->execute();
		$res = $stmt->get_result();
		$stmt->close();
		return $res->num_rows === 0 ? null : $res->fetch_assoc();
	}

	public static function getKickMessage(array $data): string {
		return Main::getGandalfMessage() . "\n§a" . ucfirst($data['block_reason']) . " was Detected!\n§cPlease disable this to join the server.\n§dDiscord - §fdiscord.fallentech.io";
	}

	public static function getRmDiscordMessage(array $data, string $staff): string {
		return "Removed Bypass #`{$data['id']}`\nPlayer - **{$data['player']}**\nRemoved by - $staff";
	}

	public static function addBypass(array $data): int {
		MySQL::ping();
		$stmt = MySQL::$db->prepare("INSERT INTO bypass (player, reason, staff) VALUES (?, ?, ?)");
		if ($stmt === false) echo MySQL::$db->error;
		$stmt->bind_param("sss", $data["player"], $data["reason"], $data["staff"]);
		$stmt->execute();
		return $stmt->insert_id;
	}

	public static function getDiscordMessage(array $data): string {
		return "Bypass was added for `{$data['player']}`\nAdded by - {$data['staff']}\nReason - {$data['reason']}";
	}

	public static function getDiscordTitle(): string {
		return "Proxy Bypass";
	}

	public static function remove(string $name): void {
		MySQL::ping();
		$stmt = MySQL::$db->prepare("DELETE FROM bypass WHERE player = ?");
		if ($stmt === false) echo MySQL::$db->error;
		$stmt->bind_param("s", $name);
		$stmt->execute();
		$stmt->close();
	}

	public static function getAll(): array {
		MySQL::ping();
		$query = MySQL::$db->query("SELECT * FROM bypass;");
		return $query->fetch_all(MYSQLI_ASSOC);
	}

	public static function sendList(CommandSender $sender): void {
		$data = self::getAll();
		$arr = array_column($data, "player");
		$sender->sendMessage(TextFormat::DARK_GREEN . "-----------" . TextFormat::BOLD . TextFormat::AQUA . " [" . TextFormat::GREEN . "Proxy Bypass List" . TextFormat::AQUA . "] " . TextFormat::RESET . TextFormat::DARK_GREEN . "-----------");
		$sender->sendMessage("§7> §e" . implode(", ", $arr));
	}

}