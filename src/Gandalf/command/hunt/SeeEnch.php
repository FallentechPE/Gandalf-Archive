<?php


namespace Gandalf\command\hunt;


use Gandalf\command\BaseCommand;
use Gandalf\command\Permissions;
use Gandalf\event\CommandLoggedEvent;
use Gandalf\Main;
use pocketmine\command\CommandSender;
use pocketmine\data\bedrock\EnchantmentIdMap;
use pocketmine\item\Item;
use pocketmine\player\Player;
use pocketmine\utils\TextFormat;

class SeeEnch extends BaseCommand {

	public const CMD_NAME = "seeench";

	public function __construct(Main $plugin) {
		parent::__construct($plugin, self::CMD_NAME, "See enchantments on held item");
	}

	public function execute(CommandSender $sender, string $commandLabel, array $args): void {
		if (!$this->func->permissionCheck($sender, Permissions::getPermission(self::CMD_NAME))) return;
		if (!isset($args[1]) or isset($args[2])) {
			$this->sendMessage($sender, "§cUsage: /seeench <player> <hand | helmet | chestplate | leggings | boots | all>");
			return;
		}
		$this->func->seeEnchants($sender, $args[0], $args[1]);
		$player = $this->pl->getServer()->getPlayerByPrefix($args[0]);
		if (!$player instanceof Player) {
			$this->sendMessage($sender, "§4[Error]§c Player not online!");
			return;
		}
		$player = $player->getName();
		$ev = new CommandLoggedEvent($sender->getName(), "seeench", $commandLabel, "Used on $player : $args[1]");
		$ev->call();
	}

	public static function sendEnchantments(CommandSender $sender, Item $item): void {
		if (count($item->getEnchantments()) !== 0) {
			$str = "";
			foreach ($item->getEnchantments() as $ench) {
				$en = EnchantmentIdMap::getInstance()->toId($ench->getType());
				$lev = $ench->getLevel();
				if ($en < 25) {
					$name = self::numberToEnchantment($en);
					$str .= "§e➼ " . $name . " " . TextFormat::WHITE . $lev;
				}
				if ($en > 99 && $en < 175) {
					$name = $ench->getType()->getName();
					$str .= "§a➼ " . $name . " " . TextFormat::WHITE . $lev;
				}
				if ($en >= 175) {
					$name = $ench->getType()->getName();
					$str .= "§b➼ " . $name . " " . TextFormat::WHITE . $lev;
				}
			}
		} else {
			$str = "§c- No Enchantments found!";
		}
		$sender->sendMessage($str);
	}

	public static function numberToEnchantment($number): string {
		return match ($number) {
			0 => 'Protection',
			1 => 'Fire Protection',
			2 => 'Feather Falling',
			3 => 'Blast Protection',
			4 => 'Projectile Protection',
			5 => 'Thorns',
			6 => 'Respiration',
			7 => 'Depth Strider',
			8 => 'Aqua Affinity',
			9 => 'Sharpness',
			10 => 'Smite',
			11 => 'Bane of Arthropods',
			12 => 'Knockback',
			13 => 'Fire Aspect',
			14 => 'Looting',
			15 => 'Efficiency',
			16 => 'Silk Touch',
			17 => 'Unbreaking',
			18 => 'Fortune',
			19 => 'Bow Power',
			20 => 'Bow Knockback',
			21 => 'Bow Flame',
			22 => 'Bow Infinity',
			default => 'N/A',
		};
	}

}