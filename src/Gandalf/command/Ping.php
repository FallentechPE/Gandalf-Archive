<?php

namespace Gandalf\command;

use Gandalf\Main;
use pocketmine\command\CommandSender;
use pocketmine\console\ConsoleCommandSender;

class Ping extends BaseCommand
{

    public const CMD_NAME = "ping";

    public function __construct(Main $plugin)
    {
        parent::__construct($plugin, self::CMD_NAME, "Get a players ping", "<player>");
    }

    public function execute(CommandSender $sender, string $commandLabel, array $args): void
    {
        if (($sender instanceof ConsoleCommandSender and !isset($args[0]) or isset($args[1]))) {
            $this->sendFTMessage($sender, "§6Usage: /ping <player>");
            return;
        }
        if (!isset($args[0])) $player = $sender;
        else {
            if (($player = $this->plugin->getServer()->getPlayerByPrefix($args[0])) === null) {
                $this->sendFTMessage($sender, "§cPlayer not found");
                return;
            }
        }
        $this->sendFTMessage($sender, "§a{$player->getName()}§e's ping : §" . $this->getPingColor($player->getNetworkSession()->getPing()) . $player->getNetworkSession()->getPing() . "ms");
    }

    public function getPingColor(int $ping): string
    {
        $map = ["b", "a", "e", "6", "c", "4", "8"];
        return $map[(int)($ping / 100) - 1] ?? $map[count($map) - 1];
    }

}