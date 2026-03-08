<?php


namespace Gandalf\command\hunt;


use Gandalf\command\BaseCommand;
use Gandalf\command\Permissions;
use Gandalf\event\CommandLoggedEvent;
use Gandalf\Main;
use pocketmine\command\CommandSender;
use pocketmine\item\Item;
use pocketmine\item\VanillaItems;
use pocketmine\player\Player;
use pocketmine\utils\TextFormat;

class SeeItem extends BaseCommand {

	public const CMD_NAME = "seeitem";

	public function __construct(Main $plugin) {
		parent::__construct($plugin, self::CMD_NAME, "See an item", "", true, ['si']);
	}

	public static function sendItemDetails(CommandSender $sender, Item $item): void {
		if ($item === VanillaItems::AIR()) {
			$sender->sendMessage("§c- Empty!");
			return;
		}
		$lorestr = implode(", ", $item->getLore());
		$cname = TextFormat::clean($item->getCustomName());
		$sender->sendMessage("§6Item : §7{$item->getName()} §6Namespace: §7{$item->getVanillaName()} §6Count: §7{$item->getCount()}\n§6Custom Name: §7$cname\n§6Extra: §7$lorestr");
	}

	public function execute(CommandSender $sender, string $commandLabel, array $args): void {
		if (!$this->func->permissionCheck($sender, Permissions::getPermission(self::CMD_NAME))) return;
		if (!isset($args[1]) or isset($args[2])) {
			$this->sendMessage($sender, "§cUsage: /$commandLabel <player> <hand | helmet | chestplate | leggings | boots | all>");
			return;
		}
		$this->func->seeItem($sender, $args[0], $args[1]);
		$player = $this->pl->getServer()->getPlayerByPrefix($args[0]);
		if (!$player instanceof Player) {
			$this->sendMessage($sender, "§4[Error]§c Player not online!");
			return;
		}
		$player = $player->getName();
		$ev = new CommandLoggedEvent($sender->getName(), "seeitem", $commandLabel, "Used on $player : $args[1]");
		$ev->call();
	}

}