<?php


namespace Gandalf\data;


use Gandalf\Utils;

class Offense {

	public const HEX = "FF7503";

	public static function get(string $name): int {
		MySQL::ping();
		$stmt = MySQL::$db->prepare("SELECT * FROM offense WHERE player=?;");
		if ($stmt === false) echo MySQL::$db->error;
		$stmt->bind_param("s", $name);
		$stmt->execute();
		$resp = $stmt->get_result();
		$count = $resp->num_rows === 0 ? 0 : $resp->fetch_all(MYSQLI_ASSOC)[0]["offenses"];
		$stmt->close();
		return $count;
	}

	public static function add(string $name, int $count): int {
		$offenses = Utils::signedValidate(self::get($name) + $count);
		$stmt = MySQL::$db->prepare("REPLACE INTO offense (player, offenses) VALUES (?, ?)");
		if ($stmt === false) echo MySQL::$db->error;
		$stmt->bind_param("si", $name, $offenses);
		$stmt->execute();
		$stmt->close();
		return $offenses;
	}

	public static function subtract(string $name, int $count): int {
		return self::add($name, -$count);
	}

	public static function getAll(): array {
		MySQL::ping();
		$query = MySQL::$db->query("SELECT * FROM offense;");
		return $query->fetch_all(MYSQLI_ASSOC);
	}

}