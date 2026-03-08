<?php


namespace Gandalf\command;


use Gandalf\Main;
use pocketmine\command\CommandSender;

class RTime extends BaseCommand
{

    public function __construct(Main $plugin)
    {
        parent::__construct($plugin, "rtime", "Time left for a auto restart");
    }

    public function execute(CommandSender $sender, string $commandLabel, array $args)
    {
        if (isset($args[0])) {
            $this->sendFTMessage($sender, "§6Usage: /rtime");
        } else {
            $this->sendFTMessage($sender, "§a" . gmdate("H:i:s", $this->pl->rtime) . " §6till restart!");
        }
    }

}