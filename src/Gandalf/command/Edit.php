<?php


namespace Gandalf\command;


use Gandalf\event\CommandLoggedEvent;
use Gandalf\Main;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;

class Edit extends BaseCommand
{

    public function __construct(Main $plugin)
    {
        parent::__construct($plugin, "edit", "Edit world toggle for op");
    }

    public function execute(CommandSender $sender, string $commandLabel, array $args)
    {
        if (!$sender instanceof Player) {
            $this->sendFTMessage($sender, "§4[Error]§c Run command in game!");
            return;
        }
        if (isset($args[0])) {
            $this->sendMessage($sender, "§cUsage: /$commandLabel");
            return;
        }
        $srank = $this->pl->getStaffAPI()->getStaffRank($sender->getName());
        $builders = ["Builder", "Head-Builder"];
        if (!$this->pl->getStaffAPI()->isHarderStaff($sender->getName()) and !in_array($srank, $builders) and !$this->pl->hasOp($sender) and !\Gandalf\data\Edit::hasAccess($sender->getName())) {
            $this->sendFTMessage($sender, "§4[Error]§c No permission!");
            return;
        }
        if (isset($this->pl->edit[$sender->getName()])) {
            if (!Main::isTrusted($sender->getName())) {
                $sender->setGamemode($this->pl->edit[$sender->getName()]);
                $this->pl->sendDiscordMessage("Edit Mode", "Edit mode is turned `Off` for **{$sender->getName()}**!", Main::BUILD_WEBHOOK, "080808", false, "", true);
            }
            unset($this->pl->edit[$sender->getName()]);
            $this->sendFTMessage($sender, "§eEdit mode is now §coff");
            $ev = new CommandLoggedEvent($sender->getName(), "edit", $commandLabel, "Disabled edit");
        } else {
            $this->pl->edit[$sender->getName()] = $sender->getGamemode();
            $this->sendFTMessage($sender, "§eEdit mode is now §aon! §cBe careful, logged on Discord!");
            if (!Main::isTrusted($sender->getName())) {
                $this->pl->sendDiscordMessage("Edit Mode", "Edit mode is turned `On` for **{$sender->getName()}**!", Main::BUILD_WEBHOOK, "080808", false, "", true);
            }
            $ev = new CommandLoggedEvent($sender->getName(), "edit", $commandLabel, "Enabled edit");
        }
        $ev->call();
	}

}