<?php


namespace Gandalf\data;


use pocketmine\entity\Skin;

class Cosmetic {

	public static function getSkinList(): array {
		MySQL::ping3();
		$query = MySQL::$db3->query("SELECT DISTINCT name FROM skin;");
		return array_map("current", $query->fetch_all(MYSQLI_ASSOC));
	}

	public static function getSkin(string $name): ?array {
		MySQL::ping3();
		$stmt = MySQL::$db3->prepare("SELECT * FROM skin WHERE name=?;");
		if ($stmt === false) echo MySQL::$db3->error;
		$stmt->bind_param("s", $name);
		$stmt->execute();
		$res = $stmt->get_result();
		$stmt->close();
		return $res->num_rows === 0 ? null : $res->fetch_assoc();
	}

	public static function saveSkin(string $name, Skin $skin): void {
		MySQL::ping3();
		$sid = $skin->getSkinId();
		$sdata = $skin->getSkinData();
		$cape = $skin->getCapeData();
		$gname = $skin->getGeometryName();
		$gdata = $skin->getGeometryData();
		$stmt = MySQL::$db3->prepare("INSERT INTO skin (name, sid, sdata, cape, gname, gdata) VALUES (?, ?, ?, ?, ?, ?)");
		if ($stmt === false) echo MySQL::$db3->error;
		$stmt->bind_param("ssssss", $name, $sid, $sdata, $cape, $gname, $gdata);
		$stmt->execute();
	}

	public static function deleteSkin(string $name): void {
		MySQL::ping3();
		$stmt = MySQL::$db3->prepare("DELETE FROM skin WHERE name = ?");
		if ($stmt === false) echo MySQL::$db3->error;
		$stmt->bind_param("s", $name);
		$stmt->execute();
		$stmt->close();
	}

}