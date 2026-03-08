<?php


namespace Gandalf\command\tempban;


use Gandalf\command\BaseCommand;
use Gandalf\command\Permissions;
use Gandalf\data\Tempban;
use Gandalf\Main;
use pocketmine\command\CommandSender;

class TBList extends BaseCommand
{

    public const CMD_NAME = "tblist";

    public function __construct(Main $plugin)
    {
        parent::__construct($plugin, self::CMD_NAME, 'Temp Ban List', "<server>", true, ["tempbanlist"]);
    }

    public function execute(CommandSender $sender, string $commandLabel, array $args): void
    {
        if (!$this->func->permissionCheck($sender, Permissions::getPermission(self::CMD_NAME))) return;
        if (!isset($args[0]) or isset($args[1])) {
            $this->sendMessage($sender, "§cUsage: /$commandLabel <server>");
            return;
        }
        Tempban::sendList($sender, strtolower($args[0]));
    }

}