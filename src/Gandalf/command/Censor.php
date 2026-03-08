<?php


namespace Gandalf\command;


use Gandalf\data\BadWord;
use Gandalf\GlobalConstants;
use Gandalf\Main;
use pocketmine\command\CommandSender;

class Censor extends BaseCommand
{

    public const CMD_NAME = "censor";

    public function __construct(Main $plugin)
    {
        parent::__construct($plugin, self::CMD_NAME, "Censor chat words", "", true, ["bw"]);
    }

    public function execute(CommandSender $sender, string $commandLabel, array $args): void
    {
		if (!$this->func->permissionCheck($sender, GlobalConstants::TRAINEE)) return;
		if (!isset($args[0])) {
			$this->sendMessage($sender, "§cUsage: /$commandLabel <add | remove | list>");
			return;
		}
		switch (strtolower($args[0])) {
			case "add":
			case "a":
				if (!$this->func->permissionCheck($sender, Permissions::getPermission(self::CMD_NAME))) return;
				if (!isset($args[1]) or isset($args[2])) {
					$this->sendMessage($sender, "§cUsage: /$commandLabel add <word>");
					return;
				}
				$word = $args[1];
				if (!ctype_alnum($word)) {
					$this->sendMessage($sender, "§4[Error]§c Invalid word specified.");
					return;
				}
				$len = strlen($word);
				if ($len < 3 or $len > 15) {
					$this->sendMessage($sender, "§4[Error]§c Word length needs to be in between 2 to 16 letters.");
					return;
				}
				if (in_array($word, Main::$bad_words, true)) {
					$this->sendMessage($sender, "§4[Error]§c `$word` is already in the censor list.");
					return;
				}
				Main::$bad_words[] = $word;
				BadWord::add($word, $sender->getName());
				$this->sendMessage($sender, "§aAdded `$word` word to the global censor list!");
				break;
			case "rm":
			case "remove":
			case "del":
				if (!$this->func->permissionCheck($sender, Permissions::getPermission(self::CMD_NAME))) return;
				if (!isset($args[1]) or isset($args[2])) {
					$this->sendMessage($sender, "§cUsage: /$commandLabel rm <word>");
					return;
				}
				$word = $args[1];
				if (!ctype_alnum($word)) {
					$this->sendMessage($sender, "§4[Error]§c Invalid word specified.");
					return;
				}
				$len = strlen($word);
				if ($len < 3 or $len > 15) {
					$this->sendMessage($sender, "§4[Error]§c Word length needs to be in between 2 to 16 letters.");
					return;
				}
				if (!in_array($word, Main::$bad_words, true)) {
					$this->sendMessage($sender, "§4[Error]§c `$word` not found in the censor list.");
					return;
				}
				$key = array_search($word, Main::$bad_words, true);
				if ($key !== false) unset(Main::$bad_words[$key]);
				BadWord::remove($word);
				$this->sendMessage($sender, "§aRemoved `$word` word from the global censor list!");
				break;
			case "list":
				if (!$this->func->permissionCheck($sender, GlobalConstants::TRAINEE)) return;
				if (isset($args[2])) {
					$this->sendMessage($sender, "§cUsage: /$commandLabel list <page>");
					return;
				}
				if (!isset($args[1])) $page = 1;
				else {
					if (!is_int((int) $args[1]) or $args[1] < 1) {
						$this->sendFTMessage($sender, "§4[Error]§e That page cannot be found.");
						return;
					} else    $page = (int)$args[1];
				}
				BadWord::sendWordList($sender, $page);
				break;
			default:
				$this->sendMessage($sender, "§cUsage: /$commandLabel <add | remove | list>");
				break;
		}
    }

}