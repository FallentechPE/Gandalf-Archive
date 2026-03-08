<?php


namespace Gandalf\command;


use Gandalf\data\Entry;
use Gandalf\Main;
use pocketmine\command\CommandSender;
use pocketmine\player\Player;

class EditAccess extends BaseCommand
{

    public const CMD_NAME = "editaccess";

    public function __construct(Main $plugin)
    {
        parent::__construct($plugin, self::CMD_NAME, "Add Staff to Edit cmd");
    }

    public function execute(CommandSender $sender, string $commandLabel, array $args): void
    {
        if ($sender instanceof Player && !Main::isTrusted($sender->getName())) {
            $this->sendMessage($sender, "§4[Error]§c No permission");
            return;
        }
        if (!isset($args[0])) {
            $this->sendMessage($sender, "§cUsage: /editaccess <add | del | list> <player>");
            return;
        }

        switch (strtolower($args[0])) {
            case "add":
            case "a":
                if (!isset($args[1]) or isset($args[2])) {
                    $this->sendMessage($sender, "§cUsage: /$commandLabel add <player>");
                    return;
                }
                $playerName = strtolower($args[1]);
                if (!Player::isValidUserName($playerName)) {
                    $this->sendMessage($sender, "§4[Error]§c Invalid username specified!");
                    return;
                }
                if (!Entry::isPlayerRegistered($playerName)) {
                    $this->sendMessage($sender, "§4[Error]§c That player never connected!");
                    return;
                }
                if (\Gandalf\data\Edit::hasAccess($playerName)) {
                    $this->sendMessage($sender, "§4[Error]§c> That Player doesnt has edit access!");
                    return;
                }
                \Gandalf\data\Edit::add($playerName);
                $this->sendMessage($sender, "§a> Added $playerName to edit access list!");

                break;
            case "rm":
            case "remove":
            case "del":
                if (!isset($args[1]) or isset($args[2])) {
                    $this->sendMessage($sender, "§cUsage: /$commandLabel del <player>");
                    return;
                }
                $playerName = strtolower($args[1]);
                if (!Player::isValidUserName($playerName)) {
                    $this->sendMessage($sender, "§4[Error]§c Invalid username specified!");
                    return;
                }
                if (!Entry::isPlayerRegistered($playerName)) {
                    $this->sendMessage($sender, "§4[Error]§c That player never connected!");
                    return;
                }
                if (!\Gandalf\data\Edit::hasAccess($playerName)) {
                    $this->sendMessage($sender, "§4[Error]§c> That Player already doesn't have edit access!");
                    return;
                }
                \Gandalf\data\Edit::remove($playerName);
                $this->sendMessage($sender, "§a> Removed $playerName from edit access list!");
                break;
            case "list":
                if (isset($args[2])) {
                    $this->sendMessage($sender, "§cUsage: /$commandLabel list <page>");
                    return;
                }
                if (!isset($args[1])) $page = 1;
                else {
                    if (!is_int((int) $args[1]) or $args[1] < 1) {
                        $this->sendFTMessage($sender, "§4[Error]§e That page cannot be found.");
                        return;
                    } else    $page = (int)$args[1];
                }
                \Gandalf\data\Edit::sendEditList($sender, $page);
                break;
            default:
                $this->sendMessage($sender, "§cUsage: /$commandLabel <add | del | list>");
                break;
        }
    }

}