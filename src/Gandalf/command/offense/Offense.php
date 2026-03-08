<?php


namespace Gandalf\command\offense;


use Gandalf\command\BaseCommand;
use Gandalf\command\Permissions;
use Gandalf\data\Entry;
use Gandalf\Main;
use pocketmine\command\CommandSender;

class Offense extends BaseCommand
{

    public const CMD_NAME = "offense";

    public function __construct(Main $plugin)
    {
        parent::__construct($plugin, self::CMD_NAME, 'Offense Search', '<player>', true, ['offenses']);
    }

    public function execute(CommandSender $sender, string $commandLabel, array $args)
    {
        if (!$this->func->permissionCheck($sender, Permissions::getPermission(self::CMD_NAME))) return;
        if (!isset($args[0]) or isset($args[1])) {
            $this->sendMessage($sender, "§cUsage: /offense <player>");
            return;
        }
        $playerName = $args[0];
        if (!Entry::isPlayerRegistered($playerName)) {
            $this->sendMessage($sender, "§4[Error]§c That player never connected!");
            return;
        }
        self::sendOffenses($sender, $playerName);
    }

    public static function sendOffenses(CommandSender $sender, string $playerName): void
    {
        $sender->sendMessage("§e> §a`$playerName` §ehas §c" . \Gandalf\data\Offense::get($playerName) . " §eoffenses.");
    }

}