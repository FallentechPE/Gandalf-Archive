<?php


namespace Gandalf\command;


use Gandalf\Main;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;

class ListPlayer extends BaseCommand
{

    public function __construct(Main $plugin)
    {
        parent::__construct($plugin, "list", "Player list", "", true, ['playerlist']);
    }

    public function execute(CommandSender $sender, string $commandLabel, array $args)
    {
        if (isset($args[0])) {
            $this->sendMessage($sender, "§cUsage: /list");
            return;
        }
        $playerNames = array_map(function (Player $player) {
            return $player->getDisplayName();
        }, array_filter($sender->getServer()->getOnlinePlayers(), function (Player $player) use ($sender) {
            return $player->isOnline() and (!($sender instanceof Player) or $sender->canSee($player));
        }));
        $sender->sendMessage("§fThere are " . count($playerNames) . "/" . $this->pl->getServer()->getMaxPlayers() . " players online");
        $sender->sendMessage(implode(", ", $playerNames));
    }

}