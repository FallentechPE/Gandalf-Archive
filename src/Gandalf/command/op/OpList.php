<?php


namespace Gandalf\command\op;


use Gandalf\command\BaseCommand;
use Gandalf\Main;
use pocketmine\command\CommandSender;

class OpList extends BaseCommand {

	public function __construct(Main $plugin) {
		parent::__construct($plugin, "oplist", "List of OPs");
	}

	public function execute(CommandSender $sender, string $commandLabel, array $args) {
		if (!$this->plugin->hasOp($sender)) {
			$this->sendMessage($sender, "§4[Error]§c No perms!");
			return;
		}
		if (count($this->pl->ops) > 0) $this->sendMessage($sender, "§a§lOP List:\n- §r§f" . implode(", ", $this->pl->ops));
		else    $this->sendMessage($sender, "§cNo OP Found on server!");
	}

}