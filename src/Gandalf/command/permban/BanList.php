<?php


namespace Gandalf\command\permban;


use Gandalf\command\BaseCommand;
use Gandalf\command\Permissions;
use Gandalf\data\PermBan;
use Gandalf\Main;
use pocketmine\command\CommandSender;

class BanList extends BaseCommand
{

    public const CMD_NAME = "banlist";

    public function __construct(Main $plugin)
    {
        parent::__construct($plugin, self::CMD_NAME, "Perm ban list", "<server>", true, ["blist"]);
    }

    public function execute(CommandSender $sender, string $commandLabel, array $args)
    {
        if (!$this->func->permissionCheck($sender, Permissions::getPermission(self::CMD_NAME))) return;
        if (!isset($args[0]) or isset($args[1])) {
            $this->sendMessage($sender, "§cUsage: /$commandLabel <server>");
            return;
        }
        PermBan::sendList($sender, strtolower($args[0]));
    }

}