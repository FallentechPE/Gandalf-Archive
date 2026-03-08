<?php


namespace Gandalf\command;


use Gandalf\Main;
use pocketmine\command\CommandSender;

class Rules extends BaseCommand
{

    public function __construct(Main $plugin)
    {
        parent::__construct($plugin, 'rules', 'Server rules');
    }

    public function execute(CommandSender $sender, string $commandLabel, array $args)
    {
        if (isset($args[0])) {
            $this->sendMessage($sender, "§cUsage: /$commandLabel");
            return;
        }
        $rules = [
            "No external files, clients, or unnatural peripherals buttons that give any advantage.",
            "No spamming or advertising in any chats.",
            "No direct toxicity, drama, or harassment.",
            "No Minecraft caused exploits, block glitching, or 4d/inappropriate skins.",
            "No sending personal information of another player.",
            "No abusing glitches, exploits, or dupes.",
            "No evading bans or using inappropriate usernames.",
            "No farm killing, organizing kills, or killing yourself for others advantage.",
            "No IRL threats such as DDoS, DOX, death, or blackmail.",
            "No more than 5 of a singular humans accounts can be online at the same time.",
            "Cooperate with staff at all times, they are here to help. Staff can moderate at reasonable and approved discretion..",
            "Attempting to bypass or alter the rules will result in an increased punishment.",
            "More detailed information regarding the rules can be found here: COMING SOON.",
			"Before joining, restart your PC if you have had a hack client open or were cheating on another server, this will ensure you wont get false banned during a ScreenShare"
        ];

        $str = "§2+-----------+ §l§b[§aServer Rules§r§l§b] §2+-----------+\n";

        foreach ($rules as $key => $rule) {
            $str .= "§e" . ++$key . "§r§7. " . $rule . "\n";
        }

        $sender->sendMessage($str);
    }

}
