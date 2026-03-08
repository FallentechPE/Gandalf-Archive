<?php


namespace Gandalf\command;


use Gandalf\Main;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;

class StaffChat extends BaseCommand
{

    public const CMD_NAME = "staffchat";

    public function __construct(Main $plugin)
    {
        parent::__construct($plugin, self::CMD_NAME, "Staff Chat", "", true, ["schat"]);
    }

    public function execute(CommandSender $sender, string $commandLabel, array $args)
    {
        if (!$this->func->permissionCheck($sender, Permissions::getPermission(self::CMD_NAME))) return;
        if (!$sender instanceof Player) {
            $this->sendMessage($sender, "§4[Error]§c Run command in game!");
            return;
        }
        if (isset($args[0])) {
            $this->sendMessage($sender, "§cUsage: /$commandLabel");
            return;
        }
        if (isset($this->pl->staffchat[$sender->getName()])) {
            unset($this->pl->staffchat[$sender->getName()]);
            $this->sendMessage($sender, "§cYou have left Staff chat!");
        } else {
            $this->pl->staffchat[$sender->getName()] = true;
            $this->sendMessage($sender, "§eYou have joined Staff chat!");
        }
    }

}