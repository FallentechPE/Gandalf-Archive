<?php


namespace Gandalf\command\tempban;


use Gandalf\command\BaseCommand;
use Gandalf\Main;
use pocketmine\command\CommandSender;

class TBNO extends BaseCommand
{

    public const CMD_NAME = "tbno";

    public function __construct(Main $plugin)
    {
        parent::__construct($plugin, self::CMD_NAME, "Tempban with no auto offense add");
    }

    public function execute(CommandSender $sender, string $commandLabel, array $args)
    {
        $this->func->tempban($sender, $commandLabel, $args, false, false, false);
    }

}