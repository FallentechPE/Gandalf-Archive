<?php


namespace Gandalf\command\hunt;


use Gandalf\command\BaseCommand;
use Gandalf\command\Permissions;
use Gandalf\event\CommandLoggedEvent;
use Gandalf\Main;
use pocketmine\command\CommandSender;
use pocketmine\player\GameMode;
use pocketmine\player\Player;

class Spectate extends BaseCommand {

	public const CMD_NAME = "spectate";

	public function __construct(Main $plugin) {
		parent::__construct($plugin, self::CMD_NAME, "Spectate a player", "<player | random>", true, ['spec']);
	}

	public function execute(CommandSender $sender, string $commandLabel, array $args) {
		if (!$sender instanceof Player) {
			$this->sendMessage($sender, "§cRun command in game.");
			return;
		}
		if (!$this->func->permissionCheck($sender, Permissions::getPermission(self::CMD_NAME))) return;
		if (!isset($args[0])) {
			if (isset($this->pl->spectate[$sender->getName()])) {
				$sender->setGamemode(GameMode::SURVIVAL());
				foreach ($this->pl->getServer()->getOnlinePlayers() as $players) {
					$players->showPlayer($sender);
				}
				unset($this->pl->spectate[$sender->getName()]);
				$this->sendMessage($sender, "§eYou're not in Spectator mode anymore!");
				$location = $sender->getLocation();
				$locationString = (int)$location->x . "-" . (int)$location->y . "-" . (int)$location->z;
				$ev = new CommandLoggedEvent($sender->getName(), "spectate", $commandLabel, "Disabled spectate $locationString");
			} else {
				foreach ($this->pl->getServer()->getOnlinePlayers() as $players) {
					$players->hidePlayer($sender);
				}
				$sender->setGamemode(GameMode::SPECTATOR());
				$this->pl->spectate[$sender->getName()] = $sender->getName();
				$this->sendMessage($sender, "§eYou're now in Spectator mode!");
				$sender->sendPopup("§eYou're now in Spectator mode!");
				$location = $sender->getLocation();
				$locationString = (int)$location->x . "-" . (int)$location->y . "-" . (int)$location->z;
				$ev = new CommandLoggedEvent($sender->getName(), "spectate", $commandLabel, "Enabled spectate at $locationString");
			}
			$ev->call();
		} else {
			if (strtolower($args[0]) == "random") {
				$array = $this->pl->getServer()->getOnlinePlayers();
				unset($array[$sender->getUniqueId()->getBytes()]);
				foreach ($array as $rid => $players) {
					if ($players->getGamemode() === GameMode::SPECTATOR()) unset($array[$rid]);
				}
				if (count($array) == 0) {
					$this->sendMessage($sender, "§4[Error]§c No one to spectate!");
					return;
				}
				$pdata = $array[array_rand($array)];
				foreach ($array as $players) {
					$players->hidePlayer($sender);
				}
				$sender->teleport($pdata->getLocation());
				$sender->setGamemode(GameMode::SPECTATOR());
				if (!isset($this->pl->spectate[$sender->getName()])) {
					$this->pl->spectate[$sender->getName()] = $sender->getName();
				}
				$name = $pdata->getName();
				$this->sendMessage($sender, "§eYou're now spectating §a$name!");
				$sender->sendPopup("§eYou're now spectating §a$name!");
				$location = $sender->getLocation();
				$locationString = (int)$location->x . "-" . (int)$location->y . "-" . (int)$location->z;
				$ev = new CommandLoggedEvent($sender->getName(), "spectate", $commandLabel, "Enabled spectate on $name (random) at $locationString");
				$ev->call();
			} else {
				$playerName = strtolower($args[0]);
				$player = $this->pl->getServer()->getPlayerByPrefix($playerName);
				if (!$player instanceof Player) {
					$this->sendMessage($sender, "§4[Error]§c That player is not online!");
				} else {
					if ($player->getName() == $sender->getName()) {
						$this->sendMessage($sender, "§4[Error]§c Cannot spectate yourself!");
						return;
					}
					foreach ($this->pl->getServer()->getOnlinePlayers() as $players) {
						$players->hidePlayer($sender);
					}
					$sender->teleport($player->getLocation());
					$sender->setGamemode(GameMode::SPECTATOR());
					if (!isset($this->pl->spectate[$sender->getName()])) {
						$this->pl->spectate[$sender->getName()] = $sender->getName();
					}
					$name = $player->getName();
					$this->sendMessage($sender, "§eYou're now spectating §a$name!");
					$sender->sendPopup("§eYou're now spectating §a$name!");
					$location = $sender->getLocation();
					$locationString = (int)$location->x . "-" . (int)$location->y . "-" . (int)$location->z;
					$ev = new CommandLoggedEvent($sender->getName(), "spectate", $commandLabel, "Enabled spectate on $name at $locationString");
					$ev->call();
				}
			}
		}
	}

}