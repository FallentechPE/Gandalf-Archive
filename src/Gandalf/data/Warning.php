<?php


namespace Gandalf\data;


use Gandalf\Main;
use mysqli;

class Warning {

	public const HEX = "FFD103";

	public const COOLDOWN = 3 * 30 * 24 * 60 * 60; // months

	public static function getDiscordTitle(): string {
		return "Warn Log";
	}

	public static function getWarns(string $name, ?mysqli $db = null): ?array {
		if ($db === null) {
			MySQL::ping();
		}
		$db = $db ?? MySQL::$db;
		$stmt = $db->prepare("SELECT * FROM warning WHERE player=?;");
		if ($stmt === false) echo $db->error;
		$stmt->bind_param("s", $name);
		$stmt->execute();
		$res = $stmt->get_result();
		$warns = [];
		$ids = [];
		while ($result = $res->fetch_assoc()) {
			if (($result['stamp'] + self::COOLDOWN) <= time()) {
				$ids[] = $result["id"];
			} else $warns[] = $result;
		}
		if (count($ids) > 0) self::removeWarns($db, $ids);
		return (count($warns) > 0) ? $warns : null;
	}

	public static function removeWarns(mysqli $db, array $ids): void {
		$idstr = "";
		foreach ($ids as $id) {
			$idstr .= "id = $id OR ";
		}
		$idstr = substr($idstr, 0, -4);
		$stmt = $db->query("DELETE FROM warning WHERE $idstr;");
		if ($stmt === false) echo $db->error;
	}

	public static function getMessage(array $data): string {
		return "§cYou were warned by a staff member! §2Warning no. - §f{$data['warncount']} §2Reason - §f`{$data['reason']}`\n§7Do /warnings to see your warnings";
	}

	public static function getDiscordMessage(array $data): string {
		return "Warned **{$data['player']}**\nWarn ID - #`{$data['id']}`\nReason - {$data['reason']}\nWarning no.- {$data['warncount']}\nWarned by - {$data['staff']}";
	}

	public static function getRmDiscordMessage(array $data, string $staff): string {
		return "Removed Warn #`{$data['id']}`\nPlayer - **{$data['player']}**\nRemoved by - $staff\nWarnings now - {$data['count']}";
	}

	public static function add(array $data): int {
		MySQL::ping();
		$time = (string)time();
		$stmt = MySQL::$db->prepare("INSERT INTO warning (player, reason, staff, stamp, server) VALUES (?, ?, ?, ?, ?)");
		if ($stmt === false) echo MySQL::$db->error;
		$stmt->bind_param("sssss", $data["player"], $data["reason"], $data["staff"], $time, Main::$servername);
		$stmt->execute();
		return $stmt->insert_id;
	}

	public static function get(int $id): ?array {
		MySQL::ping();
		$stmt = MySQL::$db->prepare("SELECT * FROM warning WHERE id=?;");
		if ($stmt === false) echo MySQL::$db->error;
		$stmt->bind_param("i", $id);
		$stmt->execute();
		$res = $stmt->get_result();
		$stmt->close();
		if ($res->num_rows !== 0) {
			$result = $res->fetch_assoc();
			if (($result['stamp'] + self::COOLDOWN) <= time()) {
				self::remove($id);
			} else return $result;
		}
		return null;
	}

	public static function remove(int $id): void {
		MySQL::ping();
		$stmt = MySQL::$db->prepare("DELETE FROM warning WHERE id=?");
		if ($stmt === false) echo MySQL::$db->error;
		$stmt->bind_param("i", $id);
		$stmt->execute();
		$stmt->close();
	}

}