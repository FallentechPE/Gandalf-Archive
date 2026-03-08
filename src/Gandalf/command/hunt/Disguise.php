<?php


namespace Gandalf\command\hunt;


use Gandalf\command\BaseCommand;
use Gandalf\command\Permissions;
use Gandalf\data\Entry;
use Gandalf\event\CommandLoggedEvent;
use Gandalf\Main;
use Gandalf\Utils;
use pocketmine\command\CommandSender;
use pocketmine\event\entity\EntityDamageEvent;
use pocketmine\network\mcpe\NetworkBroadcastUtils;
use pocketmine\network\mcpe\protocol\PlayerListPacket;
use pocketmine\network\mcpe\protocol\types\PlayerListEntry;
use pocketmine\player\Player;
use pocketmine\utils\TextFormat as TF;

class Disguise extends BaseCommand {

	public const CMD_NAME = "disguise";
	public const MAX_NAME_LENGTH = 15;

	public function __construct(Main $plugin) {
		parent::__construct($plugin, self::CMD_NAME, "Disguise for Staff", "", true, ["nick"]);
	}

	public function execute(CommandSender $sender, string $commandLabel, array $args): void {
		if (!$sender instanceof Player) {
			$this->sendMessage($sender, "§4[Error]§c Run this command in-game");
			return;
		}
		if (!$this->func->permissionCheck($sender, Permissions::getPermission(self::CMD_NAME))) return;
		if (isset($this->pl->disguise[$sender->getName()])) {
			unset($this->pl->disguise[$sender->getName()]);
			$sender->attack(new EntityDamageEvent($sender, EntityDamageEvent::CAUSE_MAGIC, 0.0));
			$sender->setDisplayName($sender->getName());
			$this->sendDisplayListPacket($sender);
			$this->sendMessage($sender, "§eDisguise §cOFF! §eYou're now back as §a{$sender->getName()}!");
			$ev = new CommandLoggedEvent($sender->getName(), "nick", $commandLabel, "Removed nick");
			$ev->call();
			return;
		}
		if (isset($args[0])) {
			if (!(ctype_alnum($args[0]))) {
				$this->sendMessage($sender, "§4[Error] §cUsername can only include letters or numbers");
				return;
			}
			$len = strlen($args[0]);
			$max = self::MAX_NAME_LENGTH;
			if ($len <= 5 or $len > $max) {
				$this->sendMessage($sender, "§4[Error] §cUsername needs to be longer than 5 and smaller than $max characters!");
				return;
			}
			if (Entry::isPlayerRegistered($args[0])) {
				$this->sendMessage($sender, "§4[Error]§c Please use a username that is not registered!");
				return;
			}
			$newuser = $args[0];
		} else {
			while (true) {
				if (!Entry::isPlayerRegistered(($newuser = self::randomUsername()))) break;
			}
		}

		$this->pl->disguise[$sender->getName()] = $newuser;
		$sender->setDisplayName($newuser);
		$this->sendDisplayListPacket($sender);
		self::setDisguiseNametag($sender, $newuser);
		Utils::defSkin($sender);
		$this->sendMessage($sender, "§eYou have been disguised as §a$newuser!");
		$ev = new CommandLoggedEvent($sender->getName(), "nick", $commandLabel, "Nicked to $newuser");
		$ev->call();
	}

	public function sendDisplayListPacket(Player $p): void {
		$pk = new PlayerListPacket();
		$pk->type = PlayerListPacket::TYPE_ADD;
		NetworkBroadcastUtils::broadcastPackets($this->pl->getServer()->getOnlinePlayers(), [PlayerListPacket::add([PlayerListEntry::createAdditionEntry($p->getUniqueId(), $p->getId(), $p->getDisplayName(), $p->getNetworkSession()->getTypeConverter()->getSkinAdapter()->toSkinData($p->getSkin()), $p->getXuid())])]);
	}

	public static function randomUsername(): string {
		$arrs = [
			"Boot Hang",
			"Race Simple",
			"Crew Listen",
			"Fault Amount",
			"Nerve Engine",
			"Bit Button",
			"Art Hearing",
			"Impact Club",
			"Breast Punch",
			"Past Course",
			"Father Ship",
			"Tourist Draw",
			"Knee Ice",
			"Honey Gate",
			"Silly Memory",
			"Abuse A",
			"Ball Stop",
			"Hit Rule",
			"Fault Soup",
			"Patient Top",
			"Bathroom Boy",
			"Mom Employer",
			"Slice Team",
			"If Beautiful",
			"Beyond Red",
			"Shape Turn",
			"Big Bother",
			"Control Loan",
			"Internet Art",
			"Future Nurse",
			"Woman Kick",
			"Man Feeling",
			"Tank War",
			"Win Dress",
			"Carpet Run",
			"Trainer Wear",
			"Gather Go",
			"Square Most",
			"Problem Grab",
			"Salad Link",
			"Image Peak",
			"Brain Lawyer",
			"Public Tank",
			"Brick Pride",
			"Sink Kill",
			"Glass Court",
			"String Work",
			"Sort Duty",
			"Party Rough",
			"Cook Version",
			"Few Single",
			"Article Rest",
			"Meet Ask",
			"Crew Leading",
			"Guitar Quit",
			"Soup Today",
			"Being Unit",
			"Guide Pot",
			"Film Star",
			"Lawyer Kid",
			"Month Change",
			"Vast While",
			"While Fee",
			"Image Couple",
			"It Mouth",
			"Rate Command",
			"Delay Blind",
			"Mail Scene",
			"Finance Data",
			"Person Wall",
			"Dream Front",
			"Flow Dad",
			"Crew Earth",
			"Queen Method",
			"A Track",
			"Cut Main",
			"Share Paint",
			"Silly Unique",
			"Client Duty",
			"Share Hotel",
			"Ladder Teach",
			"River Roof",
			"Pound Street",
			"Priest Bet",
			"Ice Yard",
			"Glove Potato",
			"Board County",
			"Tear Top",
			"Zone Average",
			"Pin Building",
			"Agency Bike",
			"Pound Guard",
			"Jump Ticket",
			"Home Poet",
			"Mode Object",
			"Estate Rent",
			"Prompt Layer",
			"Stroke Join",
			"Matter Gas",
			"Target Fix",
			"Coast Author",
			"Normal Neck",
			"Pot Rate",
			"Trust Arm",
			"Product View",
			"Travel Scale",
			"Judge Salad",
			"Funny Mud",
			"Bell Rule",
			"Steal Aside",
			"Error County",
			"Project Land",
			"Strain Fill",
			"Being Serve",
			"Sector Guy",
			"Hook Soft",
			"Forever Nose",
			"Join Tongue",
			"Minor Chart",
			"Kick Issue",
			"Foot Manner",
			"Payment Sing",
			"You Economy",
			"Sand Quiet",
			"Match Child",
			"Bath Dish",
			"Calm Search",
			"Year Steak",
			"Push Knee",
			"Dump Look",
			"Game Offer",
			"Client Bench",
			"Still System",
			"Ad Meeting",
			"Senior Pass",
			"Fight Usual",
			"Aside Baby",
			"Bicycle Art",
			"Spray Brain",
			"Stick A",
			"Local Water",
			"Female King",
			"Plane Force",
			"Teach Future",
			"Driver Pie",
			"Cable Ask",
			"User Lock",
			"Pull Rate",
			"Contact Shot",
			"Shame Mud",
			"Still Help",
			"Garbage Town",
			"Long Illegal",
			"Sick Shape",
			"Spread Lady",
		];
		$string = $arrs[array_rand($arrs)];
		$firstPart = strstr(strtolower($string), " ", true);
		$secondPart = strstr(strtolower($string), " ");
		$trimmed = trim($firstPart) . trim($secondPart) . trim(rand(0, 100)) . trim(rand(0, 100)) . trim(rand(0, 100));
		return substr($trimmed, 0, self::MAX_NAME_LENGTH - 1);
	}

	public static function setDisguiseNametag(Player $player, string $disguise, bool $render = false): void {
		if (Main::$type == "Skyblock") {
			$str = "§b<§6<§b< §l§fGuest §a$disguise §r§b>§6>§b>";
		} elseif (Main::$type == "UHC") {
			$str = "§7[7] §a{$disguise}§r";
		} elseif (Main::$type == "Factions") {
			$str = "§b<§6<§b< §l§7Member §a$disguise §r§b>§6>§b>";
		} else {
			$str = "§f$disguise";
			$player->setNameTag($str);
			return;
		}
		if ($render) {
			if (Main::$type !== "UHC") {
				$str .= "\n§l§f" . (int)$player->getHealth() . TF::RED . "HP" . TF::WHITE . "/" . $player->getMaxHealth() . TF::RED . "HP" . " §bAndroid";
			} else {
				$str .= "\n§7[§c" . (int)$player->getHealth() . "§7] §l§bAndroid";
			}
		} else {
			$str .= "\n§l§bAndroid";
		}
		$player->setNameTag($str);
	}

}
