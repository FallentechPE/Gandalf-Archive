<?php


namespace Gandalf\data;


use mysqli;

class Alias {

	public static function pasteAliasData($data): bool {
		MySQL::ping();
		if (self::checkPasteId($data['id']) !== null) return false;
		self::paste($data);
		return true;
	}

	public static function paste($data): void {
		$stamp = (string)time();
		$stmt = MySQL::$db->prepare("INSERT INTO alias_data (id, alias, player, staff, created) VALUES (?, ?, ?, ?, ?)");
		if ($stmt === false) echo MySQL::$db->error;
		$stmt->bind_param("sssss", $data["id"], $data["alias"], $data["player"], $data["staff"], $stamp);
		$stmt->execute();
		$stmt->close();
	}

	public static function checkPasteId(string $id): ?array {
		MySQL::ping();
		$stmt = MySQL::$db->prepare("SELECT * FROM alias_data WHERE id=?;");
		if ($stmt === false) echo MySQL::$db->error;
		$stmt->bind_param("s", $id);
		$stmt->execute();
		$res = $stmt->get_result();
		$stmt->close();
		return $res->num_rows === 0 ? null : $res->fetch_assoc();
	}

	public static function captureData(mysqli $db, $newdata): void {
		if (($data = self::hasEntry($db, $newdata['cid'], $newdata['player'])) !== null) {
			++$data["times"];
			$data["ip"] = $newdata['ip'];
			$data["os"] = $newdata['os'];
			$data["model"] = $newdata['model'];
			$data["did"] = $newdata['did'];
			$data["ssid"] = $newdata['ssid'];
			self::update($db, $data);
		} else {
			self::set($db, ["cid" => $newdata['cid'], "player" => $newdata['player'], "times" => 1, "ip" => $newdata['ip'], "os" => $newdata['os'], "model" => $newdata['model'], "did" => $newdata["did"], "ssid" => $newdata["ssid"]]);
		}
	}

	public static function get(string $name, ?mysqli $db = null): ?array {
		if ($db === null) MySQL::ping();
		$db = $db ?? MySQL::$db;
		$stmt = $db->prepare("SELECT * FROM alias WHERE player=?;");
		if ($stmt === false) echo $db->error;
		$stmt->bind_param("s", $name);
		$stmt->execute();
		$res = $stmt->get_result();
		$stmt->close();
		return $res->num_rows === 0 ? null : $res->fetch_all(MYSQLI_ASSOC);
	}

	public static function getByCid(string $cid, ?mysqli $db = null): ?array {
		if ($db === null) MySQL::ping();
		$db = $db ?? MySQL::$db;
		$stmt = $db->prepare("SELECT * FROM alias WHERE cid=?;");
		if ($stmt === false) echo $db->error;
		$stmt->bind_param("s", $cid);
		$stmt->execute();
		$res = $stmt->get_result();
		$stmt->close();
		return $res->num_rows === 0 ? null : $res->fetch_all(MYSQLI_ASSOC);
	}

	public static function hasEntry(mysqli $db, string $cid, string $name): ?array {
		$stmt = $db->prepare("SELECT * FROM alias WHERE player=? AND cid=?;");
		if ($stmt === false) echo $db->error;
		$stmt->bind_param("ss", $name, $cid);
		$stmt->execute();
		$res = $stmt->get_result();
		$stmt->close();
		return $res->num_rows === 0 ? null : $res->fetch_assoc();
	}

	public static function update(mysqli $db, $data): void {
		$stamp = (string)time();
		$stmt = $db->prepare("UPDATE alias SET times = ?, os = ?, model = ?, ip = ?, lastseen = ?, did=?, ssid=? WHERE id=?;");
		if ($stmt === false) echo $db->error;
		$stmt->bind_param("iisssssi", $data["times"], $data["os"], $data["model"], $data["ip"], $stamp, $data["did"], $data["ssid"], $data["id"]);
		$stmt->execute();
		$stmt->close();
	}

	public static function set(mysqli $db, $data): void {
		$stamp = (string)time();
		$stmt = $db->prepare("INSERT INTO alias (cid, player, times, os, model, ip, stamp, lastseen, did, ssid) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
		if ($stmt === false) echo $db->error;
		$stmt->bind_param("ssiissssss", $data["cid"], $data["player"], $data["times"], $data["os"], $data["model"], $data["ip"], $stamp, $stamp, $data["did"], $data["ssid"]);
		$stmt->execute();
		$stmt->close();
	}

}