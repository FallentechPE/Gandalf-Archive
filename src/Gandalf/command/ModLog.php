<?php


namespace Gandalf\command;


use Gandalf\data\Log;
use Gandalf\Main;
use Gandalf\Utils;
use pocketmine\command\CommandSender;

class ModLog extends BaseCommand
{

    public const CMD_NAME = "modlogs";

    public function __construct(Main $plugin)
    {
        parent::__construct($plugin, self::CMD_NAME, "Mod log for a player", "", true, ['modlog']);
    }

    public function execute(CommandSender $sender, string $commandLabel, array $args): void
    {
        if (!$this->func->permissionCheck($sender, Permissions::getPermission(self::CMD_NAME))) return;

        $all = Log::getAll();

        if (empty($args)) {
            Log::sendPage($sender, $all, 1);
            return;
        }

        $filters = "§eFilters: §f-page, -staff, -player, -type, -order, -server, -search";
        $flag = false;

        $pagekey = array_search("-page", $args);
        $page = 1;
        if ($pagekey !== false) {
            $flag = true;
            if (!isset($args[$pagekey + 1])) {
                $this->sendMessage($sender, "§6Usage: /$commandLabel -page <id>\n$filters");
                return;
            }
            if (($page = Utils::numValidate($args[$pagekey + 1])) === null) {
                $this->sendMessage($sender, "§4[Error]§c> Page number specified is invalid.");
                return;
            }
        }

        $playerkey = array_search("-player", $args);
        if ($playerkey !== false) {
            $flag = true;
            if (!isset($args[$playerkey + 1])) {
                $this->sendMessage($sender, "§6Usage: /$commandLabel -player <username>\n$filters");
                return;
            }
            self::filter($all, "player", $args[$playerkey + 1]);
        }

        $staffkey = array_search("-staff", $args);
        if ($staffkey !== false) {
            $flag = true;
            if (!isset($args[$staffkey + 1])) {
                $this->sendMessage($sender, "§6Usage: /$commandLabel -staff <username>\n§aStaff: §f" . implode(", ", Log::getUniqueValues("staff")));
                return;
            }
            self::filter($all, "staff", $args[$staffkey + 1]);
        }

        $skey = array_search("-search", $args);
        if ($skey !== false) {
            $flag = true;
            if (!isset($args[$skey + 1])) {
                $this->sendMessage($sender, "§6Usage: /$commandLabel -search <string>");
                return;
            }
            self::filter($all, "search", $args[$skey + 1]);
        }

        $typekey = array_search("-type", $args);
        if ($typekey !== false) {
            $flag = true;
            if (!isset($args[$typekey + 1])) {
                $this->sendMessage($sender, "§6Usage: /$commandLabel -type <username>\n§aTypes: §f" . implode(", ", Log::getUniqueValues("logtype")));
                return;
            }
            self::filter($all, "logtype", $args[$typekey + 1]);
        }

        $serverkey = array_search("-server", $args);
        if ($serverkey !== false) {
            $flag = true;
            if (!isset($args[$serverkey + 1])) {
                $this->sendMessage($sender, "§6Usage: /$commandLabel -server <server>\n§aServers: §f" . implode(", ", Log::getUniqueValues("server")));
                return;
            }
            self::filter($all, "server", $args[$serverkey + 1]);
        }

        $orderkey = array_search("-order", $args);
        if ($orderkey !== false) {
            $flag = true;
            if (!isset($args[$orderkey + 1])) {
                $this->sendMessage($sender, "§6Usage: /$commandLabel -order <asc / desc>\n$filters");
                return;
            }
            $order = strtolower($args[$orderkey + 1]);
            if ($order !== "asc" && $order !== "desc") {
                $this->sendMessage($sender, "§6Usage: /$commandLabel -order <asc / desc>\n$filters");
                return;
            }
            self::filter($all, "order", $order);
        }

        if (!$flag) {
            $this->sendMessage($sender, "§6Usage: /$commandLabel <filters>\n$filters");
            return;
        }

        Log::sendPage($sender, $all, $page);
    }

    public static function filter(array &$array, string $key, string $value): void
    {
        $value = mb_strtolower($value);
        if ($key === "order") {
            if ($value === "asc") ksort($array);
            else krsort($array);
        } elseif ($key === "search") {
            foreach ($array as $id => $data) {
                if (mb_strpos(mb_strtolower($data["message"]), $value) === false) unset($array[$id]);
            }
        } else {
            foreach ($array as $id => $data) {
                if (mb_strtolower($data[$key]) !== $value) unset($array[$id]);
            }
        }
    }

}