<?php


namespace Gandalf\data;


use Gandalf\Main;
use Gandalf\Utils;
use pocketmine\command\CommandSender;
use pocketmine\utils\TextFormat;

class BadWord {

	public static function getAll(): array {
		MySQL::ping();
		$query = MySQL::$db->query("SELECT * FROM bad_word;");
		return $query->fetch_all(MYSQLI_ASSOC);
	}

	public static function add(string $word, string $staff): void {
		MySQL::ping();
		$stmt = MySQL::$db->prepare("REPLACE INTO bad_word (word, staff) VALUES (?, ?)");
		if ($stmt === false) echo MySQL::$db->error;
		$stmt->bind_param("ss", $word, $staff);
		$stmt->execute();
		$stmt->close();
	}

	public static function remove(string $word): void {
		MySQL::ping();
		$stmt = MySQL::$db->prepare("DELETE FROM bad_word WHERE word=?");
		if ($stmt === false) echo MySQL::$db->error;
		$stmt->bind_param("s", $word);
		$stmt->execute();
		$stmt->close();
	}

	public static function sendWordList(CommandSender $sender, int $page): void {
		$all = Main::$bad_words;
		if (empty($all)) {
			$sender->sendMessage("§4[Error]§e That page cannot be found.");
			return;
		}
		$max = 15;
		if (($spliced = Utils::getSplicedArray($all, $page, $max)) === null) {
			$sender->sendMessage("§4[Error]§e That page cannot be found.");
			return;
		}
		list($pages, $array) = $spliced;
		$str = TextFormat::DARK_AQUA . "Censor List §7(Page §f$page/$pages" . "§7) §f-\n§r";
		$id = ($page - 1) * $max;
		foreach ($array as $word) {
			$str .= "§f" . ++$id . ". §a" . $word . "\n";
		}
		$sender->sendMessage($str);
	}

}