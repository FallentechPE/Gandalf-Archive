<?php


namespace Gandalf\command\hunt;


use Gandalf\command\BaseCommand;
use Gandalf\command\Permissions;
use Gandalf\event\CommandLoggedEvent;
use Gandalf\Main;
use pocketmine\command\CommandSender;
use pocketmine\entity\effect\EffectInstance;
use pocketmine\entity\effect\VanillaEffects;
use pocketmine\player\Player;

class NightVision extends BaseCommand {

	public const CMD_NAME = "nv";

	public function __construct(Main $plugin) {
		parent::__construct($plugin, self::CMD_NAME, "Unlimited Night Vision", "", true, ["nvision", "nightvision"]);
	}

	public function execute(CommandSender $sender, string $commandLabel, array $args) {
		if (!$sender instanceof Player) {
			$this->sendMessage($sender, "§cRun command in game.");
			return;
		}
		if (!$this->func->permissionCheck($sender, Permissions::getPermission(self::CMD_NAME), true)) return;
		if (isset($this->pl->nvision[$sender->getName()])) {
			unset($this->pl->nvision[$sender->getName()]);
			$this->sendMessage($sender, "§eNight Vision §cOFF!");
			$sender->getEffects()->remove(VanillaEffects::NIGHT_VISION());
		} else {
			$this->pl->nvision[$sender->getName()] = true;
			$this->sendMessage($sender, "§eNight Vision §aON!");
			$secs = 45 * 60; // 45 mins
			$effect = new EffectInstance(VanillaEffects::NIGHT_VISION(), $secs * 20, 3, false);
			$sender->getEffects()->add($effect);
		}
		$ev = new CommandLoggedEvent($sender->getName(), "nv", $commandLabel, "Enabled night vision");
		$ev->call();
	}

}