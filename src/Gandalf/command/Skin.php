<?php


namespace Gandalf\command;


use Gandalf\data\Cosmetic;
use Gandalf\event\CommandLoggedEvent;
use Gandalf\Main;
use JsonException;
use pocketmine\command\CommandSender;
use pocketmine\entity\Skin as PMSkin;
use pocketmine\player\Player;

class Skin extends BaseCommand
{

    public const CMD_NAME = "skin";

    public function __construct(Main $plugin)
    {
        parent::__construct($plugin, self::CMD_NAME, "Skin cosmetic");
    }

    public function execute(CommandSender $sender, string $commandLabel, array $args)
    {
        if (!$sender instanceof Player) {
            $this->sendFTMessage($sender, "§4[Error]§c Run command in-game");
            return;
        }
        if (!isset($args[0])) {
            $this->sendFTMessage($sender, "§6Usage: /skin <list / save / set / del / reset>");
            return;
        }
        switch (strtolower($args[0])) {

            case "list":
                if (!$this->func->permissionCheck($sender, Permissions::getPermission(self::CMD_NAME), true)) break;
                $this->sendFTMessage($sender, "§aAvailable skins: §6" . implode(", ", Cosmetic::getSkinList()));
                break;

            case "save":
            case "add":
            if (!$this->plugin->hasOp($sender) and !in_array($this->pl->getStaffAPI()->getStaffRank($sender->getName()), ["Builder", "Head-Builder"], true)) {
                $this->sendMessage($sender, "§4[Error]§c No permission!");
                break;
            }
            if (!isset($args[2])) {
                $this->sendFTMessage($sender, "§cUsage: /skin add <player> <name>");
                break;
            }
            $playerName = strtolower($args[1]);
            $player = $this->pl->getServer()->getPlayerByPrefix($playerName);
                if (!$player instanceof Player) {
                    $this->sendFTMessage($sender, "§4[Error]§c That player is not online!");
                    break;
                }
                $name = $args[2];
                $len = strlen($name);
                if ($len < 3 or $len > 15) {
                    $this->sendFTMessage($sender, "§4[Error] §cName needs to be smaller than 16 characters and greater than 2 letters!");
                    break;
                }
                if (!Player::isValidUserName($name) or !(ctype_alnum($name))) {
                    $this->sendFTMessage($sender, "§4[Error] §cInvalid skin name!");
                    break;
                }
                if (Cosmetic::getSkin($name) !== null) {
                    $this->sendFTMessage($sender, "§4[Error]§c Skin name already exists!");
                    break;
                }
                Cosmetic::saveSkin($name, $player->getSkin());
                $this->sendFTMessage($sender, "§a{$player->getName()}§e's skin saved successfully by the name §6$name");
                break;
            case "set":
                if (!$this->func->permissionCheck($sender, Permissions::getPermission(self::CMD_NAME), true) and !in_array($this->pl->getStaffAPI()->getStaffRank($sender->getName()), ["Builder", "Head-Builder"], true)) break;
                if (!isset($args[1])) {
                    $this->sendFTMessage($sender, "§6Usage: /skin set <skin name>");
                    break;
                }
                $name = $args[1];
                if (($data = Cosmetic::getSkin($name)) === null) {
                    $this->sendFTMessage($sender, "§4[Error]§c Skin name not found!\n§6Use /skin list to see available skins");
                    break;
                }
                $pskin = $sender->getSkin();
                if (!isset($this->pl->skins[$sender->getName()])) {
                    $this->pl->skins[$sender->getName()] = [
                        "id" => $pskin->getSkinId(),
                        "data" => $pskin->getSkinData(),
                        "cape" => $pskin->getCapeData(),
                        "gname" => $pskin->getGeometryName(),
                        "gdata" => $pskin->getGeometryData()
                    ];
                }
                try {
                    $sender->setSkin(new PMSkin($data["sid"], $data["sdata"], $data["cape"], $data["gname"], $data["gdata"]));
                } catch (JsonException) {
                }
                $sender->sendSkin();
                $this->sendFTMessage($sender, "§eSkin §6$name §eequipped successfully!");
				$ev = new CommandLoggedEvent($sender->getName(), "skin", $commandLabel, "Set skin to $name");
				$ev->call();
                break;
            case "del":
                if (!$this->pl->hasOp($sender)) {
                    $this->sendMessage($sender, "§4[Error]§c No permission!");
                    break;
                }
                if (!isset($args[1])) {
                    $this->sendFTMessage($sender, "§cUsage: /skin del <name>");
                    break;
                }
                $name = $args[1];
                if (Cosmetic::getSkin($name) === null) {
                    $this->sendFTMessage($sender, "§4[Error]§c Skin name not found!\n§6Use /skin list to see available skins");
                    break;
                }
                Cosmetic::deleteSkin($name);
                $this->sendFTMessage($sender, "§eSkin - §6$name §ewas deleted successfully!");
                break;
            case "reset":
                if (!$this->func->permissionCheck($sender, Permissions::getPermission(self::CMD_NAME), true) and !in_array($this->pl->getStaffAPI()->getStaffRank($sender->getName()), ["Builder", "Head-Builder"], true)) break;
                if (!isset($this->pl->skins[$sender->getName()])) {
                    $this->sendFTMessage($sender, "§4[Error]§c You havent equipped a custom skin yet!");
                    break;
                }
                $skin = $this->pl->skins[$sender->getName()];
                try {
                    $sender->setSkin(new PMSkin($skin["id"], $skin["data"], $skin["cape"], $skin["gname"], $skin["gdata"]));
                } catch (JsonException) {
                }
                $sender->sendSkin();
                unset($this->pl->skins[$sender->getName()]);
                $this->sendFTMessage($sender, "§eSkin was reset successfully!");
                break;
            default:
                $this->sendFTMessage($sender, "§6Usage: /skin <list / save / set / del / reset>");
                break;
        }
    }

}