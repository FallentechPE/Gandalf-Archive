<?php


namespace Gandalf\data;


use Gandalf\Main;
use mysqli;
use pocketmine\command\CommandSender;
use pocketmine\utils\TextFormat;

class IPBan {

	public const HEX = "FF3A00";

	public static function getByIP(string $ip): ?array {
		MySQL::ping();
		$stmt = MySQL::$db->prepare("SELECT * FROM ipban WHERE ip=?;");
		if ($stmt === false) echo MySQL::$db->error;
		$stmt->bind_param("s", $ip);
		$stmt->execute();
		$res = $stmt->get_result();
		$stmt->close();
		return $res->num_rows === 0 ? null : $res->fetch_assoc();
	}

	public static function reset(mysqli $db, string $server, bool $blacklist = false, bool $chargeback = false): void {
		$sql = "DELETE FROM ipban WHERE server=?";
		if (!$blacklist) $sql .= " AND reason NOT LIKE '%blacklist%'";
		if (!$chargeback) $sql .= " AND reason NOT LIKE '%chargeback%'";
		$stmt = $db->prepare($sql);
		if ($stmt === false) echo $db->error;
		$stmt->bind_param("s", $server);
		$stmt->execute();
		$stmt->close();
	}

	public static function getByName(string $name, ?mysqli $db = null): ?array {
		if ($db === null) MySQL::ping();
		$db = $db ?? MySQL::$db;
		$stmt = $db->prepare("SELECT * FROM ipban WHERE player=?;");
		if ($stmt === false) echo $db->error;
		$stmt->bind_param("s", $name);
		$stmt->execute();
		$res = $stmt->get_result();
		$stmt->close();
		return $res->num_rows === 0 ? null : $res->fetch_assoc();
	}

	public static function set(array $data): int {
		MySQL::ping();
		$stmt = MySQL::$db->prepare("INSERT INTO ipban (player, ip, reason, displaybanner, realbanner, server) VALUES (?, ?, ?, ?, ?, ?)");
		if ($stmt === false) echo MySQL::$db->error;
		$stmt->bind_param("ssssss", $data["player"], $data["ip"], $data["reason"], $data["displaybanner"], $data["realbanner"], $data["server"]);
		$stmt->execute();
		return $stmt->insert_id;
	}

	public static function update(int $id, array $data): void {
		MySQL::ping();
		$stmt = MySQL::$db->prepare("UPDATE ipban SET reason = ?, displaybanner = ?, realbanner = ?, server = ? WHERE id = ?;");
		if ($stmt === false) echo MySQL::$db->error;
		$stmt->bind_param("ssssi", $data["reason"], $data["displaybanner"], $data["realbanner"], $data["server"], $id);
		$stmt->execute();
	}

	public static function getKickMessage(array $data): string {
		return Main::getGandalfMessage() . "\n§7You are permanently banned.\n§2Banned by - §7{$data['displaybanner']}\n§2Reason - §7'{$data['reason']}'\n§2Appeal at - §7https://discord.fallentech.io";
	}

	public static function getDiscordTitle(): string {
		return "PermBan Alert";
	}

	public static function remove(string $name): void {
		MySQL::ping();
		$stmt = MySQL::$db->prepare("DELETE FROM ipban WHERE player=?");
		if ($stmt === false) echo MySQL::$db->error;
		$stmt->bind_param("s", $name);
		$stmt->execute();
		$stmt->close();
	}

	public static function getDiscordMessage(string $player, string $displaybanner, string $reason): string {
		return "Banned '$player' account\nBanned by - $displaybanner\nReason - $reason\n\nAppeal here by making a ticket!";
	}

	public static function loginCheck(mysqli $db, string $name, string $ip): ?array {
		$stmt = $db->prepare("SELECT * FROM ipban WHERE ip=? OR player=?;");
		if ($stmt === false) echo $db->error;
		$stmt->bind_param("ss", $ip, $name);
		$stmt->execute();
		$res = $stmt->get_result();
		$stmt->close();
		return $res->num_rows === 0 ? null : $res->fetch_assoc();
	}

	public static function getAll(): array {
		MySQL::ping();
		$query = MySQL::$db->query("SELECT * FROM ipban;");
		return $query->fetch_all(MYSQLI_ASSOC);
	}

	public static function sendList(CommandSender $sender, string $server): void {
		$array = self::getAll();
		$servers = array_unique(array_column($array, "server"));
		if (!in_array($server, array_map("strtolower", $servers))) {
			$sender->sendMessage("§4[Error]§c No IP bans on that server rn. Servers available §e- " . implode(", ", $servers));
			return;
		}
		$sender->sendMessage(TextFormat::DARK_GREEN . "-----------" . TextFormat::BOLD . TextFormat::AQUA . " [" . TextFormat::GREEN . "IP Ban List" . TextFormat::AQUA . "] " . TextFormat::RESET . TextFormat::DARK_GREEN . "-----------");
		$str = "";
		foreach ($array as $data) {
			if (strtolower($data['server']) == $server) {
				$str .= $data['player'] . ", ";
			}
		}
		$sender->sendMessage("§e" . substr($str, 0, -2));
	}

}