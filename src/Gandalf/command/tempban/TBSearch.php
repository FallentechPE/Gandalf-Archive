<?php


namespace Gandalf\command\tempban;


use Gandalf\command\BaseCommand;
use Gandalf\command\Permissions;
use Gandalf\data\Entry;
use Gandalf\data\Tempban;
use Gandalf\Main;
use pocketmine\command\CommandSender;

class TBSearch extends BaseCommand
{

    public const CMD_NAME = "tbsearch";

    public function __construct(Main $plugin)
    {
        parent::__construct($plugin, self::CMD_NAME, "Temp Ban Search", "<player>", true, ['tempbansearch']);
    }

    public function execute(CommandSender $sender, string $commandLabel, array $args)
    {
        if (!$this->func->permissionCheck($sender, Permissions::getPermission(self::CMD_NAME))) return;
        if (!isset($args[0]) or isset($args[1])) {
            $this->sendMessage($sender, "§cUsage: /$commandLabel <player>");
            return;
        }
        $playerName = strtolower($args[0]);
        if (!Entry::isPlayerRegistered($playerName)) {
            $this->sendMessage($sender, "§4[Error]§c That player never connected!");
            return;
        }
        if (($data = Tempban::get($playerName)) !== null) {
            $this->sendMessage($sender, "§e$playerName §6is banned for §a" . Tempban::checkTimer($data, true) . "! §6TempBan ID: #§7{$data['id']} §6Reason - §e{$data['reason']} §6by §e{$data['realbanner']} §6on server §e{$data['server']}!");
            return;
        }
        $this->sendMessage($sender, "§4[Error]§c> $playerName isnt temporarily banned!");
    }

}