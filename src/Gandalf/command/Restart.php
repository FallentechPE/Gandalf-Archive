<?php


namespace Gandalf\command;


use Gandalf\Main;
use pocketmine\command\CommandSender;

class Restart extends BaseCommand
{

    public function __construct(Main $plugin)
    {
        parent::__construct($plugin, "restart", "Restart a server");
    }

    public function execute(CommandSender $sender, string $commandLabel, array $args)
    {
        if (!$this->pl->hasOp($sender)) return;
        $this->pl->getServer()->shutdown();
    }

}