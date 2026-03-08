<?php


namespace Gandalf\command\permban;


use Gandalf\command\BaseCommand;
use Gandalf\Main;
use pocketmine\command\CommandSender;

class SEBan extends BaseCommand
{

    public const CMD_NAME = "seban";

    public function __construct(Main $plugin)
    {
        parent::__construct($plugin, self::CMD_NAME, "Silently Edit Perm ban of an account", "<player> <reason>");
    }

    public function execute(CommandSender $sender, string $commandLabel, array $args)
    {
        $this->func->permban($sender, $commandLabel, $args, true, true);
    }

}