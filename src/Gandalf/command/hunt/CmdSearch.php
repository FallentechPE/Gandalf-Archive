<?php


namespace Gandalf\command\hunt;


use Gandalf\command\BaseCommand;
use Gandalf\command\Permissions;
use Gandalf\event\CommandLoggedEvent;
use Gandalf\Main;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;

class CmdSearch extends BaseCommand {

	public const CMD_NAME = "cmdsearch";

	public const COMMANDS = [
		"fly" => ["core.fly", "essentials.fly.use"],
		"near" => "essentials.near",
		"fix & fixall" => ["core.fix", "fix.player"],
		"enchant" => ["core.enchant", "pocketmine.command.enchant", "enchant.id"],
		"feed" => ["core.feed", "essentials.feed"],
		"heal" => ["core.heal", "essentials.heal"],
		"effect" => ["core.effect", "pocketmine.command.effect", "effect.id"],
		"removece" => ["core.removece", "remove.ce"],
		"vanish" => "core.vanish",
		"claimallkits" => "core.claimallkit",
		"removeve" => "core.removeve",
		"condenseall" => "core.condenseall",
		"sellchest" => "core.sellchest",
		"condensechest" => "core.condensechest",
		"sellchestxp" => "core.sellchestxp",
		"ic uc" => "core.icuc",
		"ic dc" => "core.icdc"
	];

	public function __construct(Main $plugin) {
		parent::__construct($plugin, self::CMD_NAME, "Search command availability of a player");
	}

	public function execute(CommandSender $sender, string $commandLabel, array $args) {
		if (!$this->func->permissionCheck($sender, Permissions::getPermission(self::CMD_NAME))) return;
		if (!isset($args[0])) {
			$this->sendMessage($sender, "§cUsage: /$commandLabel <player>\n§6Available cmds: §e" . implode(", ", array_keys(self::COMMANDS)));
			return;
		}
		$this->func->cmdSearch($sender, $args[0]);
		$player = $this->pl->getServer()->getPlayerByPrefix($args[0]);
		if (!$player instanceof Player) {
			$this->sendMessage($sender, "§4[Error]§c Player not online!");
			return;
		}
		$player = $player->getName();
		$ev = new CommandLoggedEvent($sender->getName(), "cmdsearch", $commandLabel, "Used on $player");
		$ev->call();
	}

}