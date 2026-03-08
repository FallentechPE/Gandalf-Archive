<?php


namespace Gandalf\command;


use Gandalf\data\Entry;
use Gandalf\Main;
use pocketmine\command\CommandSender;

class Locate extends BaseCommand
{

    public const CMD_NAME = "locate";

    public function __construct(Main $plugin)
    {
        parent::__construct($plugin, self::CMD_NAME, "Locate a player on Fallentech servers", "<player>");
    }

    public function execute(CommandSender $sender, string $commandLabel, array $args)
    {
        if (!isset($args[0]) or isset($args[1])) {
            $this->sendFTMessage($sender, "§6Usage: /locate <player>");
            return;
        }
        $playerName = strtolower($args[0]);
        if ($playerName === strtolower($sender->getName())) {
            $this->sendFTMessage($sender, "§cYou're on this server, duh!");
            return;
        }
        if ($this->pl->getStaffAPI()->isSoftStaff($playerName) and !$this->pl->getStaffAPI()->isSoftStaff($sender->getName())) {
            $this->sendFTMessage($sender, "§cYou cannot locate staff!");
            return;
        }
        if (!Entry::isPlayerRegistered($playerName)) {
            $this->sendFTMessage($sender, "§4[Error]§c That player never connected!");
            return;
        }
        $this->func->sendLocateData($sender, $playerName);
    }

    /**
     * @param array $data
     * @return array
     */
    public static function getRecentData(array $data): array
    {
        $recentkey = 0;
        foreach ($data as $key => $datum) {
            if ($datum["status"] === "ON") return $datum;
            if ($datum["stamp"] > $data[$recentkey]["stamp"]) {
                $recentkey = $key;
            }
        }
        return $data[$recentkey];
    }

}