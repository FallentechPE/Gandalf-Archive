<?php


namespace Gandalf\command\permban;


use Gandalf\command\BaseCommand;
use Gandalf\Main;
use pocketmine\command\CommandSender;

class Unban extends BaseCommand
{

    public const CMD_NAME = "unban";

    public function __construct(Main $plugin)
    {
        parent::__construct($plugin, self::CMD_NAME, "Remove a perm ban", "<player> <reason>", true, ["pardon"]);
    }

    public function execute(CommandSender $sender, string $commandLabel, array $args): void
    {
        $this->func->unban($sender, $commandLabel, $args);
    }

}