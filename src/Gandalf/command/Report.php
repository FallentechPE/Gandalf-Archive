<?php


namespace Gandalf\command;


use Gandalf\Main;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;

class Report extends BaseCommand
{

    public function __construct(Main $plugin)
    {
        parent::__construct($plugin, "report", "Player reports");
    }

    public function execute(CommandSender $sender, string $commandLabel, array $args)
    {
        if (!$sender instanceof Player) {
            $this->sendMessage($sender, "§4[Error]§c Run command in game!");
            return;
        }
        if (!isset($args[1])) {
            $this->sendMessage($sender, "§6Usage: /report <player> <cause>");
            return;
        }
        $playerName = strtolower($args[0]);
        if (($player = $this->pl->getServer()->getPlayerByPrefix($playerName)) == null) {
            $this->sendMessage($sender, "§4[Error]§c That player is not online!");
            return;
        }
        if ($this->pl->getStaffAPI()->isSoftStaff($player->getName())) {
            $this->sendMessage($sender, "§4[Error]§c Cannot report Staff members!");
            return;
        }
        if (strtolower($sender->getName()) == strtolower($player->getName())) {
            $this->sendMessage($sender, "§4[Error]§c You cannot report yourself!");
            return;
        }
        array_shift($args);
        $reason = implode(" ", $args);
        $reason = trim($reason, "'");
        if (strlen($reason) < 10) {
            $this->sendMessage($sender, "§4[Error]§c> Please write a reason more than 10 letters!");
            return;
        }
        if (isset($this->pl->report[strtolower($sender->getName())])) {
            $this->sendMessage($sender, "§4[Error]§c> You can only send one report per restart!");
            return;
        }

        $this->pl->report[strtolower($sender->getName())] = true;

        $report =
            '**Suspect:** "' . $player->getName() . '"' . PHP_EOL .
            '**Cause:** "' . $reason . '"' . PHP_EOL .
            '**Reporter:** "' . $sender->getName() . '"' . PHP_EOL . PHP_EOL .
            '**Date:** "' . date("l d M, Y") . '"' . PHP_EOL . PHP_EOL .
            '**Suspect Device:** "' . $this->pl->getPlayerOS($player->getName()) . '"' . PHP_EOL .
            '**Suspect Rank:** "' . $this->pl->getPermissionManager()->getUserGroup($player->getName())->getName() . '"' . PHP_EOL;

        $this->pl->sendDiscordMessage("__New Report for " . Main::$servername . "__", $report, Main::PLAYER_REPORT_WEBHOOK, "D8F901", false, "<@&1277625712886415454> <@&1277625712173383782> <@&1277625711892631564> <@&1277625711422738462> :loudspeaker:");
        $this->sendMessage($sender, "§eStaff has been reported about §a{$player->getName()} §eon our Discord server! §6Thank you for your report!\n§aIf the report's suspect is not found breaking any rules, it might backfire on you. Please read /rules");

    }

}
