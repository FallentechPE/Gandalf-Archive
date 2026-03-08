<?php

namespace Gandalf\task\async;

use Closure;
use Gandalf\data\Alias;
use Gandalf\data\CIDBan;
use Gandalf\data\DIDBan;
use Gandalf\data\IPBan;
use Gandalf\data\MySQL;
use Gandalf\data\PermBan;
use Gandalf\data\Tempban;
use Gandalf\Main;
use Gandalf\Utils;
use mysqli;
use pmmp\thread\ThreadSafeArray;
use pocketmine\scheduler\AsyncTask;

class AliasTask extends AsyncTask {

	private string $senderName;
	private string $playerName;
	private ThreadSafeArray $onlinePlayers;
	private ThreadSafeArray $config;

	public function __construct(string $senderName, string $playerName, array $onlinePlayers, Closure $closure) {
		$this->senderName = $senderName;
		$this->playerName = $playerName;
		$this->onlinePlayers = ThreadSafeArray::fromArray($onlinePlayers);
		$this->config = ThreadSafeArray::fromArray(MySQL::$config);
		$this->storeLocal("1", $closure);
	}

	public function onRun(): void {
		$db = new mysqli($this->config['host'], $this->config['user'], $this->config['pass'], $this->config['dbname']);
		$file = false;

		if (($result = Alias::get($this->playerName, $db)) === null) {

			$message = "§4[Error]§c No alias data found for that username in database!";

		} else {

			$on = "§7[§aON§7]§r";
			$status = "§7[§cOFF§7]§r";
			$online = false;
			if (isset($this->onlinePlayers[$this->playerName])) {
				$online = true;
				$status = $on;
			}
			$message = "§6All devices and usernames attached to the devices `§e$this->playerName{$status}§6` has used:\n";

			$devlimit = 20;
			$devcount = count($result);
			if ($devcount > $devlimit) $file = true;

			foreach ($result as $no => $data) {
				$id = $no + 1;
				$active = "";
				if ($online) {
					if ($this->onlinePlayers[$this->playerName] === $data['cid']) $active = " [ACTIVE]";
				}
				$cidresult = Alias::getByCid($data['cid'], $db);
				if ($cidresult === null) continue;
				$str = "";

				$limit = 25;
				$acount = count($cidresult);
				if ($acount > $limit) $file = true;

				foreach ($cidresult as $innerdata) {
					if (CIDBan::getByCid($innerdata['player'], $db) !== null) {
						$str .= $innerdata["player"] . "[CID], ";
					} elseif (IPBan::getByName($innerdata['player'], $db) !== null) {
						$str .= $innerdata["player"] . "[IP], ";
					} elseif (PermBan::get($innerdata['player'], $db) !== null) {
						$str .= $innerdata["player"] . "[Perm], ";
					} elseif (Tempban::get($innerdata['player'], $db) !== null) {
						$str .= $innerdata["player"] . "[Temp], ";
					} elseif (DIDBan::getByDID($innerdata['player'], $db) !== null) {
						$str .= $innerdata["player"] . "[DID], ";
					} else {
						if (isset($this->onlinePlayers[$innerdata['player']])) {
							$str .= $innerdata["player"] . "[ON], ";
						} else $str .= $innerdata["player"] . ", ";
					}
				}
				$str = substr($str, 0, -2);
				$ls = ($data['lastseen'] !== null) ? date("Y-m-d", $data['lastseen']) : "-";
				$message .= "- §fDevice §6$id.§b$active §fIGNs: §e[$str] §fOS: §a" . Utils::getOS($data['os']) . " §fDevice: §6{$data['model']} §fUsed: §b{$data['times']} times §fCreated: §e" . date("Y-m-d", $data['stamp']) . " §fSeen: §e" . $ls . "\n";
				if (Main::isTrusted($this->senderName)) {
					[$result, $result2] = Utils::traceIP($data['ip']) ?? [null, null];
					if ($result !== null) {
						$city = $result["city"] ?? "";
						$region_name = $result["region_name"] ?? "";
						$country_name = $result["country_name"] ?? "";
						$continent_name = $result["continent_name"] ?? "";
						$zip = $result["zip"] ?? "";
						$message .= "§fIP: §a{$data['ip']} §fLocation: §a$city, $region_name, $country_name, $continent_name, $zip ";
					}
					if ($result2 !== null) {
						$formatted = $result2["formatted"] ?? "";
						$message .= "§fDateTime: §b$formatted\n";
					}
				}
			}
			$message .= "§cTip - All usernames you see might not be their alts.";
		}

		$this->setResult(["result" => $message, "file" => $file]);

	}

	public function onCompletion(): void {
		if (($closure = $this->fetchLocal("1")) === null) return;
		$closure($this->getResult());
	}


}