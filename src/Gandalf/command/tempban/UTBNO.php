<?php


namespace Gandalf\command\tempban;


use Gandalf\command\BaseCommand;
use Gandalf\Main;
use pocketmine\command\CommandSender;

class UTBNO extends BaseCommand
{

    public const CMD_NAME = "utbno";

    public function __construct(Main $plugin)
    {
        parent::__construct($plugin, self::CMD_NAME, "Untempban with no auto remove offense");
    }

    public function execute(CommandSender $sender, string $commandLabel, array $args)
    {
        $this->func->untempban($sender, $commandLabel, $args, false);
    }

}