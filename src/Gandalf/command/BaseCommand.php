<?php


namespace Gandalf\command;

use Gandalf\Main;
use pocketmine\command\Command;
use pocketmine\command\CommandSender;
use pocketmine\permission\Permission;
use pocketmine\permission\PermissionManager;
use pocketmine\player\Player;
use pocketmine\plugin\Plugin;
use pocketmine\plugin\PluginOwned;
use pocketmine\utils\TextFormat;

abstract class BaseCommand extends Command implements PluginOwned
{

    public Main $plugin, $pl;
    public Functions $func;
    public bool $consoleUsageMessage;

    public function __construct(Main $plugin, string $name, string $description = "", string $usageMessage = "", bool $consoleUsageMessage = true, array $aliases = [], string $permission = "") {
		parent::__construct($name, $description, $usageMessage, $aliases);
		$this->pl = $plugin;
		$this->plugin = $plugin;
		$this->func = $plugin->getFunctions();
		if ($permission === "") $permission = "core.hide";
		if (PermissionManager::getInstance()->getPermission($permission) === null) PermissionManager::getInstance()->addPermission(new Permission($permission));
		$this->setPermission($permission);
		$this->consoleUsageMessage = $consoleUsageMessage;
	}

    public function getUsage(): string
    {
        return "/" . parent::getName() . " " . parent::getUsage();
    }

    public function getPlugin(): Plugin
    {
        return $this->plugin;
    }

    public function getOwningPlugin(): Plugin
    {
        return $this->plugin;
    }

    public function sendUsage(CommandSender $sender, string $alias, bool $isConsole = false): void
    {
        $message = TextFormat::GOLD . "Usage: " . TextFormat::GRAY . "/$alias ";
        if (!$sender instanceof Player) {
            if (!$isConsole) {
                $message = TextFormat::RED . "[Error] Please run this command in-game";
            } elseif (is_string($this->consoleUsageMessage)) {
                $message .= $this->consoleUsageMessage;
            } else {
                $message .= str_replace("[player]", "<player>", parent::getUsage());
            }
        } else {
            $message .= parent::getUsage();
        }
        $this->sendMessage($sender, $message);
    }

    public function sendMessage(CommandSender $sender, string $message): void
    {
        $sender->sendMessage(Main::PREFIX . TextFormat::GOLD . $message);
    }

    public function sendFTMessage(CommandSender $sender, string $message): void
    {
        $sender->sendMessage(Main::FT_PREFIX . TextFormat::GOLD . $message);
    }

    public function testPermission(CommandSender $target, ?string $permission = null): bool
    {
        return true;
    }

}