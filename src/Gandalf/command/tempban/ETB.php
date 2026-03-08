<?php


namespace Gandalf\command\tempban;


use Gandalf\command\BaseCommand;
use Gandalf\Main;
use pocketmine\command\CommandSender;

class ETB extends BaseCommand
{

    public const CMD_NAME = "etb";

    public function __construct(Main $plugin)
    {
        parent::__construct($plugin, self::CMD_NAME, "Edit Temp Ban", "<player> <time> <reason>");
    }

    public function execute(CommandSender $sender, string $commandLabel, array $args)
    {
        $this->func->tempban($sender, $commandLabel, $args, false, true);
    }

}