<?php

namespace Gandalf\data;

use Gandalf\Utils;
use pocketmine\command\CommandSender;
use pocketmine\utils\TextFormat;

class Edit {

	public static function hasAccess(string $staff): bool {
		MySQL::ping();
		$stmt = MySQL::$db->prepare("SELECT * FROM edit WHERE staff=?;");
		if ($stmt === false) echo MySQL::$db->error;
		$stmt->bind_param("s", $staff);
		$stmt->execute();
		$res = $stmt->get_result();
		$stmt->close();
		return $res->num_rows !== 0;
	}

	public static function add(string $staff): void {
		MySQL::ping();
		$stmt = MySQL::$db->prepare("REPLACE INTO edit (staff) VALUES (?)");
		if ($stmt === false) echo MySQL::$db->error;
		$stmt->bind_param("s", $staff);
		$stmt->execute();
		$stmt->close();
	}

	public static function sendEditList(CommandSender $sender, int $page): void {
		$all = self::getAll();
		$max = 8;
		if (($spliced = Utils::getSplicedArray($all, $page, $max)) === null) {
			$sender->sendMessage("§4[Error]§e That page cannot be found.");
			return;
		}
		list($pages, $array) = $spliced;
		$str = TextFormat::DARK_AQUA . "Edit List §7(Page §f$page/$pages" . "§7) §f-\n§r";
		$id = ($page - 1) * $max;
		foreach ($array as $name => $data) {
			$str .= "§f" . ++$id . ". §a" . $data["staff"] . "\n";
		}
		$sender->sendMessage($str);
	}

	public static function getAll(): array {
		MySQL::ping();
		$query = MySQL::$db->query("SELECT * FROM edit;");
		return $query->fetch_all(MYSQLI_ASSOC);
	}

	public static function remove(string $staff): void {
		MySQL::ping();
		$stmt = MySQL::$db->prepare("DELETE FROM edit WHERE staff=?");
		if ($stmt === false) echo MySQL::$db->error;
		$stmt->bind_param("s", $staff);
		$stmt->execute();
		$stmt->close();
	}

}