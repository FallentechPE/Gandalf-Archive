<?php


namespace Gandalf\command;


use Gandalf\data\Entry;
use Gandalf\Main;
use pocketmine\command\CommandSender;

class LastSeen extends BaseCommand
{

    public const CMD_NAME = "lastseen";

    public function __construct(Main $plugin)
    {
        parent::__construct($plugin, self::CMD_NAME, "Last seen info of a player");
    }

    public function execute(CommandSender $sender, string $commandLabel, array $args)
    {
        if (!isset($args[0]) or isset($args[1])) {
            $this->sendFTMessage($sender, "§6Usage: /lastseen <player>");
            return;
        }
        $playerName = $args[0];
        if (!Entry::isPlayerRegistered($playerName)) {
            $this->sendFTMessage($sender, "§4[Error]§c That player never connected!");
            return;
        }
        $this->func->sendLastSeen($sender, $playerName);
    }

}