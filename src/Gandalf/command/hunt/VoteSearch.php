<?php


namespace Gandalf\command\hunt;


use Gandalf\command\BaseCommand;
use Gandalf\command\Permissions;
use Gandalf\GlobalConstants;
use Gandalf\Main;
use pocketmine\command\CommandSender;

class VoteSearch extends BaseCommand {

	public const CMD_NAME = "votesearch";

	public function __construct(Main $plugin) {
		parent::__construct($plugin, self::CMD_NAME, "Check if player has Voted or not under 24 hrs");
	}

	public function execute(CommandSender $sender, string $commandLabel, array $args) {
		if (!$this->func->permissionCheck($sender, Permissions::getPermission(self::CMD_NAME))) return;
		if (!isset($args[0])) {
			$this->sendMessage($sender, "§cUsage: /$commandLabel <player>");
			return;
		}
		if ($this->pl->islobby) {
			$this->sendMessage($sender, "§4[Error]§c No voting at lobby!");
			return;
		}
		if (isset($this->pl->vsqueue[strtolower($sender->getName())])) {
			$max = 10;
			$cur = $this->pl->vsqueue[strtolower($sender->getName())];
			if (($diff = time() - $cur) < $max) {
				$left = $max - $diff;
				$this->sendMessage($sender, "§4[Error]§c Please wait §6$left §cmore seconds to use this command again!");
				return;
			}
			unset($this->pl->vsqueue[strtolower($sender->getName())]);
		}
		$pname = strtolower($args[0]);
		if ($this->pl->getServer()->hasOfflinePlayerData($pname) === null) {
			$this->sendMessage($sender, "§4[Error]§c That player never connected!");
			return;
		}
		$this->sendMessage($sender, "§6Searching....!");
		$this->pl->vsqueue[strtolower($sender->getName())] = time();
		$query = "https://minecraftpocket-servers.com/api/?object=votes&element=claim&key={ServerKey}&username={Username}";
		$res = curl_init(str_replace("{Username}", urlencode($pname), str_replace("{ServerKey}", GlobalConstants::VOTEAPI_KEY, $query)));
		curl_setopt($res, CURLOPT_SSL_VERIFYPEER, false);
		curl_setopt($res, CURLOPT_SSL_VERIFYHOST, 2);
		curl_setopt($res, CURLOPT_FORBID_REUSE, 1);
		curl_setopt($res, CURLOPT_FRESH_CONNECT, 1);
		curl_setopt($res, CURLOPT_AUTOREFERER, true);
		curl_setopt($res, CURLOPT_FOLLOWLOCATION, true);
		curl_setopt($res, CURLOPT_HTTPHEADER, array("User-Agent: VoteReward"));
		curl_setopt($res, CURLOPT_RETURNTRANSFER, true);
		curl_setopt($res, CURLOPT_TIMEOUT, 5);
		$return = curl_exec($res);
		curl_close($res);
		$this->sendMessage($sender, self::getOutputString($return));
	}

	public static function getOutputString(string $result): string {
		return match ($result) {
			"0" => "Username not found on the vote website (didnt vote)",
			"1" => "Username has voted but hasn't claimed using /vote",
			"2" => "Username has voted and claimed using /vote",
			default => $result,
		};
	}

}