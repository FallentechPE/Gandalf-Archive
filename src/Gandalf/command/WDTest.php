<?php


namespace Gandalf\command;


use Gandalf\Main;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;

class WDTest extends BaseCommand
{

    public function __construct(Main $plugin)
    {
        parent::__construct($plugin, "wdtest", "Waterdog test cmd");
    }

    public function execute(CommandSender $sender, string $commandLabel, array $args)
    {
        if (!$this->pl->hasOp($sender) or !$sender instanceof Player) {
            return;
        }
        $sender->sendMessage("Running...");
        $this->pl->transferToLobby($sender);
        $sender->sendMessage("Done.");
    }

}