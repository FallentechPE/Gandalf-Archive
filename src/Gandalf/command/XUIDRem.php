<?php

namespace Gandalf\command;

use Gandalf\Main;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;

class XUIDRem extends BaseCommand
{

    public function __construct(Main $plugin)
    {
        parent::__construct($plugin, "xuidrem", "Remove xuid data for ppl changing to usernames that already exists on server.");
    }

    public function execute(CommandSender $sender, string $commandLabel, array $args)
    {
        if ($sender instanceof Player && !Main::isTrusted($sender->getName())) {
            $this->sendMessage($sender, "§4[Error]§c No permission");
            return;
        }
        if (!isset($args[0]) or isset($args[1])) {
            $this->sendMessage($sender, "§cUsage: /xuidrem <player>");
            return;
        }
        $playerName = strtolower($args[0]);
        if (!Player::isValidUserName($playerName)) {
            $this->sendMessage($sender, "§4[Error]§c Invalid username specified!");
            return;
        }
        if (file_exists($this->pl->getServer()->getDataPath() . "players/" . $playerName . ".dat")) {
            $namedtag = $this->pl->getServer()->getOfflinePlayerData($playerName);
            $namedtag->removeTag("LastKnownXUID");
            $this->pl->getServer()->saveOfflinePlayerData($playerName, $namedtag);
            $sender->sendMessage("§6> $args[0]'s xuid was reset!");
        } else {
            $this->sendMessage($sender, "§4[Error]§c User file not found!");
        }

    }

}