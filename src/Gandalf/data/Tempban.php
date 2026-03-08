<?php


namespace Gandalf\data;


use Gandalf\Main;
use mysqli;
use pocketmine\command\CommandSender;
use pocketmine\utils\TextFormat;

class Tempban {

	public const HEX = "F95B01";

	public static function get(string $name, ?mysqli $db = null): ?array {
		if ($db === null) MySQL::ping();
		$db = $db ?? MySQL::$db;
		$stmt = $db->prepare("SELECT * FROM tempban WHERE player=?;");
		if ($stmt === false) echo $db->error;
		$stmt->bind_param("s", $name);
		$stmt->execute();
		$res = $stmt->get_result();
		$stmt->close();
		if ($res->num_rows === 0) return null;
		elseif (self::checkTimer(($data = $res->fetch_assoc()), false, $db) === null) return null;
		else return $data;
	}

	public static function set(array $data): int {
		MySQL::ping();
		$stmt = MySQL::$db->prepare("INSERT INTO tempban (player, reason, displaybanner, realbanner, until, server) VALUES (?, ?, ?, ?, ?, ?)");
		if ($stmt === false) echo MySQL::$db->error;
		$stmt->bind_param("ssssss", $data["player"], $data["reason"], $data["displaybanner"], $data["realbanner"], $data["until"], $data["server"]);
		$stmt->execute();
		return $stmt->insert_id;
	}

	public static function update(int $id, array $data): void {
		MySQL::ping();
		$stmt = MySQL::$db->prepare("UPDATE tempban SET reason = ?, displaybanner = ?, realbanner = ?, until = ?, server = ? WHERE id = ?;");
		if ($stmt === false) echo MySQL::$db->error;
		$stmt->bind_param("sssssi", $data["reason"], $data["displaybanner"], $data["realbanner"], $data["until"], $data["server"], $id);
		$stmt->execute();
	}

	public static function getDiscordMessage(string $player, string $reason, string $displaybanner, string $offense, string $str): string {
		return "Temporarily banned '$player'\nDuration - $str!\nReason - '$reason'\nOffense no. - $offense\nBanned by - $displaybanner\n\nAppeal here by making a ticket";
	}

	public static function reset(mysqli $db, string $server, bool $blacklist = false, bool $chargeback = false): void {
		$sql = "DELETE FROM tempban WHERE server=?";
		if (!$blacklist) $sql .= " AND reason NOT LIKE '%blacklist%'";
		if (!$chargeback) $sql .= " AND reason NOT LIKE '%chargeback%'";
		$stmt = $db->prepare($sql);
		if ($stmt === false) echo $db->error;
		$stmt->bind_param("s", $server);
		$stmt->execute();
		$stmt->close();
	}

	public static function getDiscordTitle(): string {
		return "TempBan Alert";
	}

	public static function getKickMessage(array $data, string $time): string {
		return Main::getGandalfMessage() . "\n§7You are temporarily banned for " . $time . ".\n§2Banned by - §7{$data['displaybanner']}\n§2Reason - §7'{$data['reason']}'\n§2Appeal at - §7https://discord.fallentech.io";
	}

	public static function remove(string $name, ?mysqli $mysqli = null): void {
		$db = $mysqli ?? MySQL::$db;
		$stmt = $db->prepare("DELETE FROM tempban WHERE player = ?");
		if ($stmt === false) echo $db->error;
		$stmt->bind_param("s", $name);
		$stmt->execute();
		$stmt->close();
	}

	public static function loginCheck(mysqli $db, string $name): ?array {
		$stmt = $db->prepare("SELECT * FROM tempban WHERE player=?;");
		if ($stmt === false) echo $db->error;
		$stmt->bind_param("s", $name);
		$stmt->execute();
		$res = $stmt->get_result();
		$stmt->close();
		if ($res->num_rows === 0) return null;
		elseif (self::checkTimer(($data = $res->fetch_assoc()), false, $db) === null) return null;
		else return $data;
	}

	public static function checkTimer(array $data, bool $timestr = false, ?mysqli $mysqli = null): ?string {
		if ($data["until"] > time()) {
			if ($timestr)
				return Main::getTimeStr($data["until"] - time());
			else return "none";
		}
		self::remove($data["player"], $mysqli);
		return null;
	}

	public static function getAll(): array {
		MySQL::ping();
		$query = MySQL::$db->query("SELECT * FROM tempban;");
		return $query->fetch_all(MYSQLI_ASSOC);
	}

	public static function sendList(CommandSender $sender, string $server): void {
		$array = self::getAll();
		$servers = array_unique(array_column($array, "server"));
		if (!in_array($server, array_map("strtolower", $servers))) {
			$sender->sendMessage("§4[Error]§c No temp bans on that server. Servers available §e- " . implode(", ", $servers));
			return;
		}
		$sender->sendMessage(TextFormat::DARK_GREEN . "-----------" . TextFormat::BOLD . TextFormat::AQUA . " [" . TextFormat::GREEN . "Temp Ban List" . TextFormat::AQUA . "] " . TextFormat::RESET . TextFormat::DARK_GREEN . "-----------");
		$str = "";
		foreach ($array as $data) {
			if (strtolower($data['server']) == $server) {
				if (self::checkTimer($data) !== null) {
					$str .= $data['player'] . ", ";
				}
			}
		}
		$sender->sendMessage("§e" . substr($str, 0, -2));
	}

}