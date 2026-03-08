<?php


namespace Gandalf\command\tempban;


use Gandalf\command\BaseCommand;
use Gandalf\Main;
use pocketmine\command\CommandSender;

class UTB extends BaseCommand
{

    public const CMD_NAME = "utb";

    public function __construct(Main $plugin)
    {
        parent::__construct($plugin, self::CMD_NAME, 'Remove Temp Ban', '<player>', true, ['untempban']);
    }

    public function execute(CommandSender $sender, string $commandLabel, array $args)
    {
        $this->func->untempban($sender, $commandLabel, $args);
    }

}