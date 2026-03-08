<?php


namespace Gandalf\data;

use Gandalf\Utils;
use mysqli;
use pocketmine\command\CommandSender;
use pocketmine\utils\TextFormat;

class Entry {

	public static function checkPlayer(mysqli $db, $data): ?array {
		$return = null;
		if (($alldata = self::getPlayerRegistration($db, $data['xuid'])) === null) {
			self::registerPlayer($db, $data);
		} else {
			$lastEntry = array_pop($alldata);
			if ($lastEntry !== null && $lastEntry['player'] !== $data['player']) {
				self::nameChange($db, $data['player'], $lastEntry['id']);
				Log::nameChange($db, $lastEntry['player'], $data['player']);
				$return = ["old" => $lastEntry['player'], "new" => $data['player'], "xuid" => $data['xuid']];
			}
			$str = "";
			foreach ($alldata as $per) {
				$str .= "id = " . $per["id"] . " OR ";
			}
			if ($str !== "") {
				$str = substr($str, 0, -4);
				$db->query("DELETE FROM entry WHERE $str;");
			}
		}
		return $return;
	}

	public static function nameChange(mysqli $db, string $new, int $id): void {
		$db->query("UPDATE entry SET player='$new' WHERE id=$id;");
	}

	public static function registerPlayer(mysqli $db, $data): void {
		$stamp = (string)time();
		$player = $data['player'];
		$xuid = $data['xuid'];
		$locale = $data['locale'];
		$stmt = $db->prepare("INSERT INTO entry (player, xuid, locale, stamp) VALUES (?, ?, ?, ?)");
		if ($stmt === false) echo $db->error;
		$stmt->bind_param("ssss", $player, $xuid, $locale, $stamp);
		$stmt->execute();
		$stmt->close();
	}

	public static function getEntryByDb(mysqli $db, string $name): ?array {
		$stmt = $db->prepare("SELECT * FROM entry WHERE player=?;");
		if ($stmt === false) echo $db->error;
		$stmt->bind_param("s", $name);
		$stmt->execute();
		$res = $stmt->get_result();
		$stmt->close();
		return $res->fetch_all(MYSQLI_ASSOC);
	}

	public static function getEntry(string $name): ?array {
		MySQL::ping();
		$stmt = MySQL::$db->prepare("SELECT * FROM entry WHERE player=?;");
		if ($stmt === false) echo MySQL::$db->error;
		$stmt->bind_param("s", $name);
		$stmt->execute();
		$res = $stmt->get_result();
		$stmt->close();
		return $res->fetch_assoc();
	}

	public static function isPlayerRegistered(string $name): bool {
		MySQL::ping();
		if ((str_contains($name, "'")) or (str_contains($name, '"'))) return false;
		$stmt = MySQL::$db->prepare("SELECT * FROM entry WHERE player=?;");
		if ($stmt === false) echo MySQL::$db->error;
		$stmt->bind_param("s", $name);
		$stmt->execute();
		return $stmt->get_result()->num_rows !== 0;
	}

	private static function getPlayerRegistration(mysqli $db, string $xuid): ?array {
		$stmt = $db->prepare("SELECT * FROM entry WHERE xuid=?;");
		if ($stmt === false) echo $db->error;
		$stmt->bind_param("s", $xuid);
		$stmt->execute();
		$res = $stmt->get_result();
		return $res->num_rows === 0 ? null : $res->fetch_all(MYSQLI_ASSOC);
	}

	public static function browseUsernames(string $part): ?array {
		MySQL::ping();
		$part = "%" . $part . "%";
		$stmt = MySQL::$db->prepare("SELECT DISTINCT(player) FROM entry WHERE player LIKE ?;");
		if ($stmt === false) echo MySQL::$db->error;
		$stmt->bind_param("s", $part);
		$stmt->execute();
		$res = $stmt->get_result();
		$stmt->close();
		return $res->num_rows === 0 ? null : $res->fetch_all(MYSQLI_ASSOC);
	}

	public static function sendBrowsePage(CommandSender $sender, string $part, int $page): void {
		if (($all = self::browseUsernames($part)) === null) {
			$sender->sendMessage("§4[Error]§e That page cannot be found.");
			return;
		}
		$max = 8;
		if (($spliced = Utils::getSplicedArray($all, $page, $max)) === null) {
			$sender->sendMessage("§4[Error]§e That page cannot be found.");
			return;
		}
		list($pages, $array) = $spliced;
		$str = TextFormat::DARK_AQUA . "Usernames containing §a`$part` §7(Page §f$page/$pages" . "§7) §c" . count($all) . " results §f-\n§r";
		$id = ($page - 1) * $max;
		foreach ($array as $data) {
			$str .= "§f" . ++$id . ". §a" . $data["player"] . "\n";
		}
		$sender->sendMessage($str);
	}

}