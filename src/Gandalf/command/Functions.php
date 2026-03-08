<?php


namespace Gandalf\command;


use Exception;
use Gandalf\command\cidban\BanCID;
use Gandalf\command\cidban\UnbanCID;
use Gandalf\command\didban\BanDID;
use Gandalf\command\didban\UnbanDID;
use Gandalf\command\hunt\CmdSearch;
use Gandalf\command\hunt\SeeEnch;
use Gandalf\command\hunt\SeeItem;
use Gandalf\command\ipban\BanIP;
use Gandalf\command\ipban\UnbanIP;
use Gandalf\command\kick\Kick;
use Gandalf\command\permban\Ban;
use Gandalf\command\permban\Unban;
use Gandalf\command\tempban\TB;
use Gandalf\command\tempban\UTB;
use Gandalf\data\Alias;
use Gandalf\data\CIDBan;
use Gandalf\data\DIDBan;
use Gandalf\data\Entry;
use Gandalf\data\IPBan;
use Gandalf\data\Log;
use Gandalf\data\Logger;
use Gandalf\data\Offense;
use Gandalf\data\PermBan;
use Gandalf\data\Tempban;
use Gandalf\data\Warning;
use Gandalf\GlobalConstants;
use Gandalf\LogConstants;
use Gandalf\Main;
use Gandalf\task\async\AliasTask;
use Gandalf\Utils;
use InvalidArgumentException;
use pmmp\RconServer\RconCommandSender;
use pocketmine\command\CommandSender;
use pocketmine\lang\Translatable;
use pocketmine\math\Vector3;
use pocketmine\nbt\NBT;
use pocketmine\nbt\tag\DoubleTag;
use pocketmine\nbt\tag\FloatTag;
use pocketmine\nbt\tag\ListTag;
use pocketmine\nbt\tag\StringTag;
use pocketmine\player\Player;
use pocketmine\utils\TextFormat;

class Functions
{
    private Main $pl;

    public function __construct(Main $plugin)
    {
        $this->pl = $plugin;
    }

    public function tempban(CommandSender $sender, string $cmd, array $args, bool $silent = false, bool $edit = false, bool $addoffense = true): void
    {
        if (!$this->permissionCheck($sender, Permissions::getPermission(TB::CMD_NAME))) return;
        if ($this->pl->islobby) {
            $this->sendMessage($sender, "§4[Error]§c No banning on lobby!");
            return;
        }
        if ($sender instanceof RconCommandSender) {
            if (!isset($args[3])) {
                $this->sendMessage($sender, "§cUsage: /" . $cmd . " <player> <your name> <limit = 1mn | 1hr | 1dy> <reason>\n§emn §f-> §e1-60 Minutes | hr §f-> §e1-24 Hours | dy §f-> §e1-30 Days");
                return;
            }
            $realbanner = $args[1];
            if (!$this->pl->getStaffAPI()->isSoftStaff($realbanner)) {
                $this->sendMessage($sender, "Staff name not found.");
                return;
            }
            $stamp = strtolower($args[2]);
            $sliceno = 3;
        } else {
            if (!isset($args[2])) {
                $this->sendMessage($sender, "§cUsage: /" . $cmd . " <player> <limit = 1mn | 1hr | 1dy> <reason>\n§emn §f-> §e1-60 Minutes | hr §f-> §e1-24 Hours | dy §f-> §e1-30 Days");
                return;
            }
            $realbanner = $sender->getName();
            $stamp = strtolower($args[1]);
            $sliceno = 2;
        }
        $extra = "";
        $displaybanner = $realbanner;
        if ($silent) {
            $displaybanner = "Rcon";
            $extra = "silently ";
        }
        $playerName = strtolower($args[0]);
        if (!Entry::isPlayerRegistered($playerName)) {
            $this->sendMessage($sender, "§4[Error]§c That player never connected!");
            return;
        }
        if (PermBan::get($playerName) !== null) {
            $this->sendMessage($sender, "§4[Error]§c> That Player is already perm banned");
            return;
        }
        $tbstatus = Tempban::get($playerName);
        if (!$edit) {
            if ($tbstatus !== null) {
                $this->sendMessage($sender, "§4[Error]§c> That Player is already Temp banned!");
                return;
            }
            $extra .= "created";
        } else {
            if ($tbstatus === null) {
                $this->sendMessage($sender, "§4[Error]§c> $playerName isnt temp banned to edit!");
                return;
            }
            $extra .= "edited";
        }
        if (($arr = Utils::timeValidate(substr($stamp, -2), substr($stamp, 0, -2))) === null) {
            $this->sendMessage($sender, "§4[Error]§c> Time specified is invalid or exceeds limit!");
            return;
        }
        [$str, $minutes] = $arr;

        $sliced = array_slice($args, $sliceno);
        $reason = implode(" ", $sliced);
        $reason = trim($reason, "'");
        $length = strlen($reason);
        if ($length < 3 or $length > 100) {
            $this->sendMessage($sender, "§4[Error]§c> Please write a reason between 3 & 100 letters!");
            return;
        }

        $until = time() + ($minutes * 60);
        $data = ["player" => $playerName, "reason" => $reason, "displaybanner" => $displaybanner, "realbanner" => $realbanner, "until" => (string)$until, "server" => Main::$servername];
        if ($tbstatus === null) $id = Tempban::set($data);
        else {
            Tempban::update($tbstatus["id"], $data);
            $id = $tbstatus["id"];
        }
        $offense = "";
        $offcount = "-";
        if ($addoffense) {
            $offcount = (string)Offense::add($playerName, 1);
            Log::record(LogConstants::OFFENSE, $playerName, $realbanner, "Offense was auto added when tempban #$id was $extra! Changed to - $offcount", $id);
            $offense = " §6Offense no. - §e$offcount";
        }
        Log::record(LogConstants::TEMPBAN, $playerName, $realbanner, "TempBan #$id was $extra for `$reason` for $str", $id);
        if (!$silent) {
            $this->pl->getServer()->broadcastMessage("§7§l[§6TempBan§7]§e> §6Temporarily banned §e$playerName §6for §a$str! §6Reason - §b'$reason'" . $offense);
        }
        $this->pl->sendDiscordMessage(Tempban::getDiscordTitle(), Tempban::getDiscordMessage($playerName, $reason, $displaybanner, $offcount, $str), Main::REPORTER_WEBHOOK, Tempban::HEX, true);
        $this->sendMessage($sender, "Temporarily banned §e$playerName §6for §a$str! §6Reason - §b'$reason'$offense §6on server §e" . Main::$servername);
        $this->pl->kickPlayer($playerName, Tempban::getKickMessage($data, $str));
    }

	public function didban(CommandSender $sender, string $cmd, array $args, bool $silent = false, bool $edit = false): void
	{
		if (!$this->permissionCheck($sender, Permissions::getPermission(BanDID::CMD_NAME))) return;
		if ($this->pl->islobby) {
			$this->sendMessage($sender, "§4[Error]§c No banning on lobby!");
			return;
		}
		if ($sender instanceof RconCommandSender) {
			if (!isset($args[2])) {
				$this->sendMessage($sender, "§cUsage: /$cmd <player> <your name> <reason>");
				return;
			}
			$realbanner = $args[1];
			if (!$this->pl->getStaffAPI()->isSoftStaff($realbanner)) {
				$this->sendMessage($sender, "Staff name not found.");
				return;
			}
			$sliceno = 2;
		} else {
			if (!isset($args[1])) {
				$this->sendMessage($sender, "§cUsage: /$cmd <player> <reason>");
				return;
			}
			$realbanner = $sender->getName();
			$sliceno = 1;
		}
		$displaybanner = $realbanner;
		$extra = "";
		if ($silent) {
			$displaybanner = "Rcon";
			$extra = "silently ";
		}
		$playerName = strtolower($args[0]);
		if (Tempban::get($playerName) !== null) {
			$this->sendMessage($sender, "§4[Error]§c> That Player is Temp banned");
			return;
		}
		$did = "---";
		if (!$edit) {
			$player = $this->pl->getServer()->getPlayerByPrefix($playerName);
			if (!$player instanceof Player) {
				$this->sendMessage($sender, "§4[Error]§c That player isnt online!");
				return;
			}
			$banstatus = DIDBan::getByName($playerName);
			if ($banstatus !== null) {
				$this->sendMessage($sender, "§4[Error]§c> $playerName is already DID banned!");
				return;
			}
			$extraData = $player->getNetworkSession()->getPlayerInfo()->getExtraData();
			$did = $extraData["DeviceId"];
			$banstatus = DIDBan::getByDID($did);
			if ($banstatus !== null) {
				$this->sendMessage($sender, "§4[Error]§c> That Device ID is already banned!");
				return;
			}
			$extra .= "created";
		} else {
			$banstatus = DIDBan::getByName($playerName);
			if ($banstatus === null) {
				$this->sendMessage($sender, "§4[Error]§c> $playerName isnt DID banned to edit!");
				return;
			}
			$extra .= "edited";
		}

		$spliced = array_slice($args, $sliceno);
		$reason = implode(" ", $spliced);
		$reason = trim($reason, "'");
		$length = strlen($reason);
		if ($length < 3 or $length > 100) {
			$this->sendMessage($sender, "§4[Error]§c> Please write a reason between 3 and 100 letters!");
			return;
		}

		$data = ["player" => $playerName, "reason" => $reason, "displaybanner" => $displaybanner, "realbanner" => $realbanner, "server" => Main::$servername];
		if (!$edit) {
			$data["did"] = $did;
			$id = DIDBan::set($data);
		} else {
			DIDBan::update($banstatus["id"], $data);
			$id = $banstatus["id"];
		}
		Log::record(LogConstants::DIDBAN, $playerName, $realbanner, "BanDID #$id was $extra for `$reason` {DID: $did}", $id);
		if (!$silent) {
			$this->pl->getServer()->broadcastMessage("§7§l[§6PermBan§7]§e> §6Permanently banned §e$playerName §6for §a$reason");
		}
		if (!$edit) $this->pl->sendDiscordMessage(DIDBan::getDiscordTitle(), DIDBan::getDiscordMessage($playerName, $displaybanner, $reason), Main::REPORTER_WEBHOOK, DIDBan::HEX, true);
        $this->sendMessage($sender, "Successfully DID Perm Banned §e$playerName §6for reason §f`$reason`!");
        $this->pl->kickPlayer($playerName, (DIDBan::getKickMessage($data)));
	}

    public function cidban(CommandSender $sender, string $cmd, array $args, bool $silent = false, bool $edit = false): void
    {
        if (!$this->permissionCheck($sender, Permissions::getPermission(BanCID::CMD_NAME))) return;
        if ($this->pl->islobby) {
            $this->sendMessage($sender, "§4[Error]§c No banning on lobby!");
            return;
        }
        if ($sender instanceof RconCommandSender) {
            if (!isset($args[2])) {
                $this->sendMessage($sender, "§cUsage: /$cmd <player> <your name> <reason>");
                return;
            }
            $realbanner = $args[1];
            if (!$this->pl->getStaffAPI()->isSoftStaff($realbanner)) {
                $this->sendMessage($sender, "Staff name not found.");
                return;
            }
            $sliceno = 2;
        } else {
            if (!isset($args[1])) {
                $this->sendMessage($sender, "§cUsage: /$cmd <player> <reason>");
                return;
            }
            $realbanner = $sender->getName();
            $sliceno = 1;
        }
        $displaybanner = $realbanner;
        $extra = "";
        if ($silent) {
            $displaybanner = "Rcon";
            $extra = "silently ";
        }
        $playerName = strtolower($args[0]);
        if (Tempban::get($playerName) !== null) {
            $this->sendMessage($sender, "§4[Error]§c> That Player is Temp banned");
            return;
        }
        $cid = "---";
        if (!$edit) {
            $player = $this->pl->getServer()->getPlayerByPrefix($playerName);
            if (!$player instanceof Player) {
                $this->sendMessage($sender, "§4[Error]§c That player isnt online!");
                return;
            }
            $banstatus = CIDBan::getByName($playerName);
            if ($banstatus !== null) {
                $this->sendMessage($sender, "§4[Error]§c> $playerName is already CID banned!");
                return;
            }
            $extraData = $player->getNetworkSession()->getPlayerInfo()->getExtraData();
            $cid = $extraData["ClientRandomId"];
            $banstatus = CIDBan::getByCid($cid);
            if ($banstatus !== null) {
                $this->sendMessage($sender, "§4[Error]§c> That Device ID is already banned!");
                return;
            }
            $extra .= "created";
        } else {
            $banstatus = CIDBan::getByName($playerName);
            if ($banstatus === null) {
                $this->sendMessage($sender, "§4[Error]§c> $playerName isnt CID banned to edit!");
                return;
            }
            $extra .= "edited";
        }

        $spliced = array_slice($args, $sliceno);
        $reason = implode(" ", $spliced);
        $reason = trim($reason, "'");
        $length = strlen($reason);
        if ($length < 3 or $length > 100) {
            $this->sendMessage($sender, "§4[Error]§c> Please write a reason between 3 and 100 letters!");
            return;
        }

        $data = ["player" => $playerName, "reason" => $reason, "displaybanner" => $displaybanner, "realbanner" => $realbanner, "server" => Main::$servername];
        if (!$edit) {
            $data["cid"] = $cid;
            $id = CIDBan::set($data);
        } else {
            CIDBan::update($banstatus["id"], $data);
            $id = $banstatus["id"];
        }
        Log::record(LogConstants::CIDBAN, $playerName, $realbanner, "BanCID #$id was $extra for `$reason` {CID: $cid}", $id);
        if (!$silent) {
            $this->pl->getServer()->broadcastMessage("§7§l[§6PermBan§7]§e> §6Permanently banned §e$playerName §6for §a$reason");
        }
        if (!$edit) $this->pl->sendDiscordMessage(CIDBan::getDiscordTitle(), CIDBan::getDiscordMessage($playerName, $displaybanner, $reason), Main::REPORTER_WEBHOOK, CIDBan::HEX, true);
        $this->sendMessage($sender, "Successfully CID Perm Banned §e$playerName §6for reason §f`$reason`!");
        $this->pl->kickPlayer($playerName, (CIDBan::getKickMessage($data)));
    }

    public function ipban(CommandSender $sender, string $cmd, array $args, bool $silent = false, bool $edit = false): void
    {
        if (!$this->permissionCheck($sender, Permissions::getPermission(BanIP::CMD_NAME))) return;
        if ($this->pl->islobby) {
            $this->sendMessage($sender, "§4[Error]§c No banning on lobby!");
            return;
        }
        if ($sender instanceof RconCommandSender) {
            if (!isset($args[2])) {
                $this->sendMessage($sender, "§cUsage: /$cmd <player> <your name> <reason>");
                return;
            }
            $realbanner = $args[1];
            if (!$this->pl->getStaffAPI()->isSoftStaff($realbanner)) {
                $this->sendMessage($sender, "Staff name not found.");
                return;
            }
            $sliceno = 2;
        } else {
            if (!isset($args[1])) {
                $this->sendMessage($sender, "§cUsage: /$cmd <player> <reason>");
                return;
            }
            $realbanner = $sender->getName();
            $sliceno = 1;
        }
        $displaybanner = $realbanner;
        $extra = "";
        if ($silent) {
            $displaybanner = "Rcon";
            $extra = "silently ";
        }
        $playerName = strtolower($args[0]);
        if (Tempban::get($playerName) !== null) {
            $this->sendMessage($sender, "§4[Error]§c> That Player is Temp banned");
            return;
        }
        $ip = "---";
        if (!$edit) {
            $player = $this->pl->getServer()->getPlayerByPrefix($playerName);
            if (!$player instanceof Player) {
                $this->sendMessage($sender, "§4[Error]§c That player isnt online!");
                return;
            }
            $banstatus = IPBan::getByName($playerName);
            if ($banstatus !== null) {
                $this->sendMessage($sender, "§4[Error]§c> $playerName is already IP banned!");
                return;
            }
            $ip = $player->getNetworkSession()->getIp();
            $banstatus = IPBan::getByIP($ip);
            if ($banstatus !== null) {
                $this->sendMessage($sender, "§4[Error]§c> That IP is already banned!");
                return;
            }
            $extra .= "created";
        } else {
            $banstatus = IPBan::getByName($playerName);
            if ($banstatus === null) {
                $this->sendMessage($sender, "§4[Error]§c> $playerName isnt IP banned to edit!");
                return;
            }
            $extra .= "edited";
        }

        $spliced = array_slice($args, $sliceno);
        $reason = implode(" ", $spliced);
        $reason = trim($reason, "'");
        $length = strlen($reason);
        if ($length < 3 or $length > 100) {
            $this->sendMessage($sender, "§4[Error]§c> Please write a reason between 3 and 100 letters!");
            return;
        }

        $data = ["player" => $playerName, "reason" => $reason, "displaybanner" => $displaybanner, "realbanner" => $realbanner, "server" => Main::$servername];
        if (!$edit) {
            $data["ip"] = $ip;
            $id = IPBan::set($data);
        } else {
            IPBan::update($banstatus["id"], $data);
            $id = $banstatus["id"];
        }
        Log::record(LogConstants::IPBAN, $playerName, $realbanner, "BanIP #$id was $extra for `$reason`", $id);
        if (!$silent) {
            $this->pl->getServer()->broadcastMessage("§7§l[§6PermBan§7]§e> §6Permanently banned §e$playerName §6for §a$reason");
        }
        if (!$edit) $this->pl->sendDiscordMessage(IPBan::getDiscordTitle(), IPBan::getDiscordMessage($playerName, $displaybanner, $reason), Main::REPORTER_WEBHOOK, IPBan::HEX, true);
        $this->sendMessage($sender, "Successfully IP Perm Banned §e$playerName §6for reason §f`$reason`!");
        $this->pl->kickPlayer($playerName, (IPBan::getKickMessage($data)));
    }

    public function permban(CommandSender $sender, string $cmd, array $args, bool $silent = false, bool $edit = false): void
    {
        if (!$this->permissionCheck($sender, Permissions::getPermission(Ban::CMD_NAME))) return;
        if ($this->pl->islobby) {
            $this->sendMessage($sender, "§4[Error]§c No banning on lobby!");
            return;
        }
        if ($sender instanceof RconCommandSender) {
            if (!isset($args[2])) {
                $this->sendMessage($sender, "§cUsage: /$cmd <player> <your name> <reason>");
                return;
            }
            $realbanner = $args[1];
            if (!$this->pl->getStaffAPI()->isSoftStaff($realbanner)) {
                $this->sendMessage($sender, "Staff name not found.");
                return;
            }
            $sliceno = 2;
        } else {
            if (!isset($args[1])) {
                $this->sendMessage($sender, "§cUsage: /$cmd <player> <reason>");
                return;
            }
            $realbanner = $sender->getName();
            $sliceno = 1;
        }
        $displaybanner = $realbanner;
        $extra = "";
        if ($silent) {
            $displaybanner = "Rcon";
            $extra = "silently ";
        }
        $playerName = strtolower($args[0]);
        if (!Player::isValidUserName($playerName)) {
            $this->sendMessage($sender, "§4[Error]§c Invalid username specified!");
            return;
        }
        if (($data = Tempban::get($playerName)) !== null) {
            Tempban::remove($playerName);
            $id = $data["id"];
            Log::record(LogConstants::UNTEMPBAN, $playerName, $realbanner, "UnTempban to #$id was applied for `perm banning`", $id);
            $offenses = Offense::subtract($playerName, 1);
            Log::record(LogConstants::RMOFFENSE, $playerName, $realbanner, "Offense was auto removed when unban for tempban #$id was applied! Changed to - $offenses", $id);
            $this->sendMessage($sender, "§eRemoved temp ban of player to perm ban.");
        }
        $banstatus = PermBan::get($playerName);
        if (!$edit) {
            if ($banstatus !== null) {
                $this->sendMessage($sender, "§4[Error]§c> That Player is already Perm banned!");
                return;
            }
            $extra .= "created";
        } else {
            if ($banstatus === null) {
                $this->sendMessage($sender, "§4[Error]§c> $playerName isnt perm banned to edit!");
                return;
            }
            $extra .= "edited";
        }

        $spliced = array_slice($args, $sliceno);
        $reason = implode(" ", $spliced);
        $reason = trim($reason, "'");
        $length = strlen($reason);
        if ($length < 3 or $length > 100) {
            $this->sendMessage($sender, "§4[Error]§c> Please write a reason between 3 and 100 letters!");
            return;
        }

        $data = ["player" => $playerName, "reason" => $reason, "displaybanner" => $displaybanner, "realbanner" => $realbanner, "server" => Main::$servername];
        if ($banstatus === null) $id = PermBan::set($data);
        else {
            PermBan::update($banstatus["id"], $data);
            $id = $banstatus["id"];
        }
        Log::record(LogConstants::PERMBAN, $playerName, $realbanner, "PermBan #$id was $extra for `$reason`", $id);
        if (!$silent) {
            $this->pl->getServer()->broadcastMessage("§7§l[§6PermBan§7]§e> §6Permanently banned §e$playerName §6for §a$reason");
        }
        if (!$edit) $this->pl->sendDiscordMessage(PermBan::getDiscordTitle(), PermBan::getDiscordMessage($playerName, $displaybanner, $reason), Main::REPORTER_WEBHOOK, PermBan::HEX, true);
        $this->sendMessage($sender, "Successfully Perm Banned §e$playerName §6for reason §f`$reason`!");
        $this->pl->kickPlayer($playerName, (PermBan::getKickMessage($data)));
    }

    public function untempban(CommandSender $sender, string $cmd, array $args, bool $rmoffense = true): void
    {
        if (!$this->permissionCheck($sender, Permissions::getPermission(UTB::CMD_NAME))) return;
        if ($sender instanceof RconCommandSender) {
            if (!isset($args[2])) {
                $this->sendMessage($sender, "§cUsage: /$cmd <player> <your name> <reason>");
                return;
            }
            $realunbanner = $args[1];
            if (!$this->pl->getStaffAPI()->isSoftStaff($realunbanner)) {
                $this->sendMessage($sender, "Staff name not found.");
                return;
            }
            $sliceno = 2;
        } else {
            if (!isset($args[1])) {
                $this->sendMessage($sender, "§cUsage: /$cmd <player> <reason>");
                return;
            }
            $realunbanner = $sender->getName();
            $sliceno = 1;
        }
        $playerName = strtolower($args[0]);
        if (!Entry::isPlayerRegistered($playerName)) {
            $this->sendMessage($sender, "§4[Error]§c That player never connected!");
            return;
        }
        if (($data = Tempban::get($playerName)) === null) {
            $this->sendMessage($sender, "§4[Error]§c> $playerName isnt temporaily banned!");
            return;
        }
        $spliced = array_slice($args, $sliceno);
        $reason = implode(" ", $spliced);
        $reason = trim($reason, "'");
        $length = strlen($reason);
        if ($length < 3 or $length > 100) {
            $this->sendMessage($sender, "§4[Error]§c> Please write a reason between 3 and 100 letters!");
            return;
        }
        Tempban::remove($playerName);
        $id = $data["id"];
        Log::record(LogConstants::UNTEMPBAN, $playerName, $realunbanner, "UnTempban to #$id was applied for `$reason`", $id);
        $offenses = "-";
        if ($rmoffense) {
            $offenses = Offense::subtract($playerName, 1);
            Log::record(LogConstants::RMOFFENSE, $playerName, $realunbanner, "Offense was auto removed when unban for tempban #$id was applied! Changed to - $offenses", $id);
            $this->sendMessage($sender, "§eRemoved 1 offense of the player.");
        }
        $this->pl->sendDiscordMessage(Tempban::getDiscordTitle(), "Removed **Temp** Ban of '$playerName'\nRemoved by - $realunbanner\nReason - '$reason'\nOffenses now - " . $offenses, Main::REPORTER_WEBHOOK, Tempban::HEX);
        $this->sendMessage($sender, "Successfully removed Temp ban of §e$playerName §6for Reason - §f`$reason`!");
    }

    public function unban(CommandSender $sender, string $cmd, array $args): void
    {
        if (!$this->permissionCheck($sender, Permissions::getPermission(Unban::CMD_NAME))) return;
        if ($sender instanceof RconCommandSender) {
            if (!isset($args[2])) {
                $this->sendMessage($sender, "§cUsage: /$cmd <player> <your name> <reason>");
                return;
            }
            $realunbanner = $args[1];
            if (!$this->pl->getStaffAPI()->isSoftStaff($realunbanner)) {
                $this->sendMessage($sender, "Staff name not found.");
                return;
            }
            $sliceno = 2;
        } else {
            if (!isset($args[1])) {
                $this->sendMessage($sender, "§cUsage: /$cmd <player> <reason>");
                return;
            }
            $realunbanner = $sender->getName();
            $sliceno = 1;
        }
        $playerName = strtolower($args[0]);
        if (($data = PermBan::get($playerName)) === null) {
            $this->sendMessage($sender, "§4[Error]§c> $playerName isnt perm banned!");
            return;
        }
        $spliced = array_slice($args, $sliceno);
        $reason = implode(" ", $spliced);
        $reason = trim($reason, "'");
        $length = strlen($reason);
        if ($length < 3 or $length > 100) {
            $this->sendMessage($sender, "§4[Error]§c> Please write a reason between 3 and 100 letters!");
            return;
        }
        PermBan::remove($playerName);
        $id = $data["id"];
        Log::record(LogConstants::UNBAN, $playerName, $realunbanner, "Unban to #$id was applied for `$reason`", $id);
        $this->pl->sendDiscordMessage(PermBan::getDiscordTitle(), "Removed **Perm** Ban of '$playerName' account\nRemoved by - $realunbanner\nReason - '$reason'", Main::REPORTER_WEBHOOK, PermBan::HEX);
        $this->sendMessage($sender, "Successfully removed Perm ban of §e$playerName §6for Reason - §f`$reason`!");
    }

	public function undidban(CommandSender $sender, string $cmd, array $args): void
	{
		if (!$this->permissionCheck($sender, Permissions::getPermission(UnbanDID::CMD_NAME))) return;
		if ($sender instanceof RconCommandSender) {
			if (!isset($args[2])) {
				$this->sendMessage($sender, "§cUsage: /$cmd <player> <your name> <reason>");
				return;
			}
			$realunbanner = $args[1];
			if (!$this->pl->getStaffAPI()->isSoftStaff($realunbanner)) {
				$this->sendMessage($sender, "Staff name not found.");
				return;
			}
			$sliceno = 2;
		} else {
			if (!isset($args[1])) {
				$this->sendMessage($sender, "§cUsage: /$cmd <player> <reason>");
				return;
			}
			$realunbanner = $sender->getName();
			$sliceno = 1;
		}
		$playerName = strtolower($args[0]);
		if (($data = DIDBan::getByName($playerName)) === null) {
			$this->sendMessage($sender, "§4[Error]§c> $playerName isnt DID banned!");
			return;
		}
		$spliced = array_slice($args, $sliceno);
		$reason = implode(" ", $spliced);
		$reason = trim($reason, "'");
		$length = strlen($reason);
		if ($length < 3 or $length > 100) {
			$this->sendMessage($sender, "§4[Error]§c> Please write a reason between 3 and 100 letters!");
			return;
		}
		DIDBan::remove($playerName);
		$id = $data["id"];
		Log::record(LogConstants::UNDIDBAN, $playerName, $realunbanner, "UnDidban to #$id was applied for `$reason`", $id);
		$this->pl->sendDiscordMessage(DIDBan::getDiscordTitle(), "Removed **Perm** Ban of '$playerName' account\nRemoved by - $realunbanner\nReason - '$reason'", Main::REPORTER_WEBHOOK, DIDBan::HEX);
		$this->sendMessage($sender, "Successfully removed DID ban of §e$playerName §6for Reason - §f`$reason`!");
	}

    public function uncidban(CommandSender $sender, string $cmd, array $args): void
    {
        if (!$this->permissionCheck($sender, Permissions::getPermission(UnbanCID::CMD_NAME))) return;
        if ($sender instanceof RconCommandSender) {
            if (!isset($args[2])) {
                $this->sendMessage($sender, "§cUsage: /$cmd <player> <your name> <reason>");
                return;
            }
            $realunbanner = $args[1];
            if (!$this->pl->getStaffAPI()->isSoftStaff($realunbanner)) {
                $this->sendMessage($sender, "Staff name not found.");
                return;
            }
            $sliceno = 2;
        } else {
            if (!isset($args[1])) {
                $this->sendMessage($sender, "§cUsage: /$cmd <player> <reason>");
                return;
            }
            $realunbanner = $sender->getName();
            $sliceno = 1;
        }
        $playerName = strtolower($args[0]);
        if (($data = CIDBan::getByName($playerName)) === null) {
            $this->sendMessage($sender, "§4[Error]§c> $playerName isnt CID banned!");
            return;
        }
        $spliced = array_slice($args, $sliceno);
        $reason = implode(" ", $spliced);
        $reason = trim($reason, "'");
        $length = strlen($reason);
        if ($length < 3 or $length > 100) {
            $this->sendMessage($sender, "§4[Error]§c> Please write a reason between 3 and 100 letters!");
            return;
        }
        CIDBan::remove($playerName);
        $id = $data["id"];
        Log::record(LogConstants::UNCIDBAN, $playerName, $realunbanner, "UnCidban to #$id was applied for `$reason`", $id);
        $this->pl->sendDiscordMessage(CIDBan::getDiscordTitle(), "Removed **Perm** Ban of '$playerName' account\nRemoved by - $realunbanner\nReason - '$reason'", Main::REPORTER_WEBHOOK, CIDBan::HEX);
        $this->sendMessage($sender, "Successfully removed CID ban of §e$playerName §6for Reason - §f`$reason`!");
    }

    public function unipban(CommandSender $sender, string $cmd, array $args): void
    {
        if (!$this->permissionCheck($sender, Permissions::getPermission(UnbanIP::CMD_NAME))) return;
        if ($sender instanceof RconCommandSender) {
            if (!isset($args[2])) {
                $this->sendMessage($sender, "§cUsage: /$cmd <player> <your name> <reason>");
                return;
            }
            $realunbanner = $args[1];
            if (!$this->pl->getStaffAPI()->isSoftStaff($realunbanner)) {
                $this->sendMessage($sender, "Staff name not found.");
                return;
            }
            $sliceno = 2;
        } else {
            if (!isset($args[1])) {
                $this->sendMessage($sender, "§cUsage: /$cmd <player> <reason>");
                return;
            }
            $realunbanner = $sender->getName();
            $sliceno = 1;
        }
        $playerName = strtolower($args[0]);
        if (($data = IPBan::getByName($playerName)) === null) {
            $this->sendMessage($sender, "§4[Error]§c> $playerName isnt IP banned!");
            return;
        }
        $spliced = array_slice($args, $sliceno);
        $reason = implode(" ", $spliced);
        $reason = trim($reason, "'");
        $length = strlen($reason);
        if ($length < 3 or $length > 100) {
            $this->sendMessage($sender, "§4[Error]§c> Please write a reason between 3 and 100 letters!");
            return;
        }
        IPBan::remove($playerName);
        $id = $data["id"];
        Log::record(LogConstants::UNIPBAN, $playerName, $realunbanner, "UnIPban to #$id was applied for `$reason`", $id);
        $this->pl->sendDiscordMessage(IPBan::getDiscordTitle(), "Removed **Perm** Ban of '$playerName' account\nRemoved by - $realunbanner\nReason - '$reason'", Main::REPORTER_WEBHOOK, IPBan::HEX);
        $this->sendMessage($sender, "Successfully removed IP ban of §e$playerName §6for Reason - §f`$reason`!");
    }

    public function kick(CommandSender $sender, string $cmd, array $args, bool $force, bool $silent): void
    {
        if (!$this->permissionCheck($sender, Permissions::getPermission(Kick::CMD_NAME))) return;
        if ($sender instanceof RconCommandSender) {
            if (!isset($args[2])) {
                $this->sendMessage($sender, "§cUsage: /$cmd <player> <your name> <reason>");
                return;
            }
            $staff = $args[1];
            if (!$this->pl->getStaffAPI()->isSoftStaff($staff)) {
                $this->sendMessage($sender, "Staff name not found.");
                return;
            }
            $sliceno = 2;
        } else {
            if (!isset($args[1])) {
                $this->sendMessage($sender, "§cUsage: /$cmd <player> <reason>");
                return;
            }
            $staff = $sender->getName();
            $sliceno = 1;
        }
        $playerName = strtolower($args[0]);
        if (!($player = $this->pl->getServer()->getPlayerByPrefix($playerName)) instanceof Player) {
            $this->sendMessage($sender, "Player not online");
            return;
        }
        $spliced = array_slice($args, $sliceno);
        $reason = implode(" ", $spliced);
        $reason = trim($reason, "'");
        $length = strlen($reason);
        if ($length < 3 or $length > 100) {
            $this->sendMessage($sender, "§4[Error]§c> Please write a reason between 3 and 100 letters!");
            return;
        }
        if ($this->pl->getStaffAPI()->isSoftStaff($player->getName())) {
            $this->sendMessage($sender, "§4[Error]§c> Cannot kick a fellow staff member (not cool)!");
            return;
        }
        $fmsg = "";
        if (!$force) {
            $player->kick("§2You have been kicked by a Staff member!\n§2Reason - §f`" . $reason . "`");
            if (!$silent) $this->pl->getServer()->broadcastMessage("§7§l[§6Kick§7]§e> §e{$player->getName()} §6has been kicked for `§a$reason`");
            $this->sendMessage($sender, "Successfully kicked §e{$player->getName()}");
        } else {
            $fmsg = "Force ";
            $this->pl->fkicks[strtolower($player->getName())] = $reason;
            $player->kick("§2You have been kicked §ctill next restart §2by a Staff member!\n§2Reason - §f`" . $reason . "`");
            if (!$silent) $this->pl->getServer()->broadcastMessage("§7§l[§6Kick§7]§e> §e{$player->getName()} §6has been kicked till restart for `§a$reason`");
            $this->sendMessage($sender, "Successfully force kicked §e{$player->getName()} §etill next restart!");
        }
        Log::record(LogConstants::KICK, $playerName, $staff, "{$fmsg}Kicked for `$reason`");
        $this->pl->sendDiscordMessage($fmsg . "Kick Reporter!", "Kicked '{$player->getName()}'\nKicked by - $staff\nReason - '$reason'", Main::LOG_WEBHOOK, "FFC503");
    }

    public function freezePlayer(CommandSender $sender, string $playerName, string $staff): void
    {
        $player = $this->pl->getServer()->getPlayerByPrefix($playerName);
        if (!$player instanceof Player) {
            $this->sendMessage($sender, "§4[Error]§c Player not online!");
            return;
        }

        if (!isset($this->pl->freeze[$player->getName()])) {

            $this->pl->freeze[$player->getName()] = true;
            $this->removePet($player);
            $player->setNoClientPredictions(true);

            $this->sendMessage($player, "§cYou have been frozen by a staff member!");
            $this->sendMessage($sender, "§cYou have frozen §a" . $player->getName());

            Log::record(LogConstants::FREEZE, $player->getName(), $staff, "Frozen");

        } else {

            unset($this->pl->freeze[$player->getName()]);
            $player->setNoClientPredictions(false);

            $this->sendMessage($player, "§eYou have been unfrozen by a staff member");
            $this->sendMessage($sender, "§eYou have unfrozen " . $player->getName());

            Log::record(LogConstants::FREEZE, $player->getName(), $staff, "Unfrozen");

        }
    }

	public function teleportToSpawn(CommandSender $sender, string $playerName): void
	{
		$player = $this->pl->getServer()->getPlayerByPrefix($playerName);
		if (!$player instanceof Player) {
			$this->sendMessage($sender, "§4[Error]§c Player not online!");
			return;
		}
		$warp = $this->pl->getServer()->getWorldManager()->getDefaultWorld()->getSpawnLocation();
		$warp->getWorld()->loadChunk($warp->x >> 4, $warp->z >> 4);
		$pos = $warp->getWorld()->getSafeSpawn($warp);
		$pos->add(0, 1, 0); // add 1 block above
		$player->teleport($pos, 0.0, 0.0);
		$player->setSpawn($pos);
	}

    public function forceDefaultSkin(CommandSender $sender, string $playerName, string $staff, string $flag = "yes"): void
    {
        $player = $this->pl->getServer()->getPlayerByPrefix($playerName);
        if (!$player instanceof Player) {
            $this->sendMessage($sender, "§4[Error]§c That player is not online");
            return;
        }
        if (isset($this->pl->defskin[$player->getName()])) {
            $this->sendMessage($sender, "§4[Error]§c Player is already in force defskin mode.");
            return;
        }
        if ($this->pl->getStaffAPI()->isSoftStaff($player->getName()) or $player->hasPermission("core.staff")) {
            $this->sendMessage($sender, "§4[Error]§c Cant change staff's skin!");
            return;
        }
        try {
            Utils::defSkin($player);
            $this->sendMessage($sender, "§eCensored skin of §a{$player->getName()}!");
            $extra = "";
            if ($flag == "yes") {
                $extra = " till restart";
                $this->pl->defskin[$player->getName()] = true;
                $this->sendMessage($sender, "§6Forced skin, they wont be able to change it" . $extra);
            }
            Log::record(LogConstants::DEFSKIN, $player->getName(), $staff, "Censored the skin$extra");
        } catch (Exception $e) {
            $this->pl->getLogger()->error($e);
        }
    }

    public function sendWarns(CommandSender $sender, string $playerName): void
    {
        if (($data = Warning::getWarns($playerName)) === null) {
            $this->sendMessage($sender, "§e$playerName §cisnt warned once!");
            return;
        }
        $this->sendMessage($sender, "§eWarn list for `§a{$playerName}§e` -");
        $str = "";
        foreach ($data as $no => $wdata) {
            $id = $no + 1;
            $str .= "§aWarn §c$id. §2ID: §f#{$wdata['id']} §2Reason - §f`{$wdata['reason']}§f` §2by §f{$wdata['staff']} §2on §f{$wdata['server']} §2at §f" . date("Y-m-d", $wdata['stamp']) . "\n";
        }
        $sender->sendMessage($str);
    }

    public function seeItem(CommandSender $sender, string $pname, string $type = "all"): void
    {
        if (!($player = $this->pl->getServer()->getPlayerByPrefix($pname)) instanceof Player) {
            $this->sendMessage($sender, "§4[Error]§c That player is not online");
            return;
        }
        if ($type != "hand" && $type != "helmet" && $type != "chestplate" && $type != "leggings" && $type != "boots" && $type != "all") {
            $this->sendMessage($sender, "§4[Error]§c Wrong type specified.\n§cUsage: /si <player> <all | hand | helmet | chestplate | leggings | boots>");
            return;
        }
        $utype = ucfirst($type);
        if ($type == "hand") {
            SeeItem::sendItemDetails($sender, $player->getInventory()->getItemInHand());
        } elseif ($type == "all") {
            SeeItem::sendItemDetails($sender, $player->getInventory()->getItemInHand());
            SeeItem::sendItemDetails($sender, $player->getArmorInventory()->getHelmet());
            SeeItem::sendItemDetails($sender, $player->getArmorInventory()->getChestplate());
            SeeItem::sendItemDetails($sender, $player->getArmorInventory()->getLeggings());
            SeeItem::sendItemDetails($sender, $player->getArmorInventory()->getBoots());
        } else {
            $armorfunc = "get" . $utype;
            SeeItem::sendItemDetails($sender, $player->getArmorInventory()->$armorfunc());
        }
    }

    public function seeEnchants(CommandSender $sender, string $pname, string $type = "all"): void
    {
        if (!($player = $this->pl->getServer()->getPlayerByPrefix($pname)) instanceof Player) {
            $this->sendMessage($sender, "§4[Error]§c That player is not online");
            return;
        }
        if ($type != "hand" && $type != "helmet" && $type != "chestplate" && $type != "leggings" && $type != "boots" && $type != "all") {
            $this->sendMessage($sender, "§4[Error]§c Wrong type specified.\n§cUsage: /seeench <player> <all | hand | helmet | chestplate | leggings | boots>");
            return;
        }
        $utype = ucfirst($type);
        $this->sendMessage($sender, "§6Enchantments on §a{$player->getName()}§6's §b$utype §6Item(s):");
        if ($type == "hand") {
            SeeEnch::sendEnchantments($sender, $player->getInventory()->getItemInHand());
        } elseif ($type == "all") {
            SeeEnch::sendEnchantments($sender, $player->getInventory()->getItemInHand());
            SeeEnch::sendEnchantments($sender, $player->getArmorInventory()->getHelmet());
            SeeEnch::sendEnchantments($sender, $player->getArmorInventory()->getChestplate());
            SeeEnch::sendEnchantments($sender, $player->getArmorInventory()->getLeggings());
            SeeEnch::sendEnchantments($sender, $player->getArmorInventory()->getBoots());
        } else {
            $armorfunc = "get" . $utype;
            SeeEnch::sendEnchantments($sender, $player->getArmorInventory()->$armorfunc());
        }
    }

    public function seeEffects(CommandSender $sender, string $playerName): void
    {
        if (!($player = $this->pl->getServer()->getPlayerByPrefix($playerName)) instanceof Player) {
            $this->sendMessage($sender, "§4[Error]§c That player is not online");
            return;
        }
        $effects = $player->getEffects()->all();
        if (empty($effects)) {
            $this->sendMessage($sender, "§a{$player->getName()} §chas no effects on.");
        } else {
            $this->sendMessage($sender, "§a{$player->getName()}§e's effects -");
            $text = '';
            foreach ($effects as $effect) {
                $str = ($effect->getType()->getName() instanceof Translatable) ? $effect->getType()->getName()->getText() : $effect->getType()->getName();
                $text .= "§a" . $str . "§7[§6" . $effect->getEffectLevel() . "§7]§f, ";
            }
            $sender->sendMessage(substr($text, 0, -2));
        }
    }

    public function sendFTMessage(CommandSender $sender, string $message): void
    {
        $sender->sendMessage(Main::FT_PREFIX . TextFormat::GOLD . $message);
    }

    public function sendLocateData(CommandSender $sender, string $playerName): void
    {
        if (($data = Logger::get($playerName)) === null) {
            $this->sendFTMessage($sender, "§e`$playerName` §6hasn't connected to any Fallentech server since 12th June, 2020!");
        } else {
            $data = Locate::getRecentData($data);
            if ($data["status"] === "ON") {
                $this->sendFTMessage($sender, "§e`$playerName` §6is online on Fallentech §a{$data["server"]} §6server");
            } else {
                $this->sendFTMessage($sender, "§e`$playerName` §6is not online on any Fallentech server! §aLast seen on server §f- {$data["server"]} §7(§c" . Main::getTimeStr(time() - $data['stamp'], true) . " §fago§7)");
            }
        }
    }

    public function sendLastSeen(CommandSender $sender, string $playerName): void
    {
        if ($this->pl->islobby) {
            $this->sendFTMessage($sender, "§4[Error]§c Cannot be used on lobby!");
            return;
        }
        $player = $this->pl->getServer()->getOfflinePlayer($playerName);
        $entry = Entry::getEntry($playerName);
        $rank = $this->pl->getPermissionManager()->getUserGroup($playerName)->getName();

        if (!is_int((int) $first = $player->getFirstPlayed())) {
            $this->sendFTMessage($sender, "§f" . str_repeat("-", 10) . " §aLast Seen §f" . str_repeat("-", 10) . "\n§ePlayer §f- $playerName\n§eXUID §f- {$entry['xuid']}\n§cRank §f- $rank\n§cThat player never connected on this server (this season)!");
            return;
        }

        $date2 = date("l, F j, Y", floor($first / 1000));
        $time2 = date("h:ia", $first);

        $firstjoin = date("l, F j Y", $fsp = $entry['stamp']) . " at " . date("h:ia", $fsp);

        $this->sendFTMessage($sender, "§f" . str_repeat("-", 10) . " §aLast Seen §f" . str_repeat("-", 10) . "\n§ePlayer §f- $playerName\n§eXUID §f- {$entry['xuid']}\n§cRank §f- $rank\n§6First Seen §f- " . $firstjoin . "\n§6Started playing this season §f- " . $date2 . " at " . $time2);
        if ($player instanceof Player && $player->getName() === $player->getDisplayName()) $online = true;
        else    $online = false;
        if (!$online) {
            $date = date("l, F j, Y", floor(($last = $player->getLastPlayed() / 1000)));
            $time = date("h:ia", floor($last));
            $status = "§cOFFLINE";
            $sender->sendMessage("§dStatus §f- " . $status . "\n§bLast Seen on this server §f- " . $date . " at " . $time . " §7(§c" . Main::getTimeStr(time() - $last) . " §fago§7)");
            return;
        } else    $status = "§aONLINE";
        $sender->sendMessage("§dStatus §f- " . $status);
    }

    public function flySearch(CommandSender $sender, string $pname): void
    {
        if ($this->pl->islobby) {
            $this->sendMessage($sender, "§4[Error]§c No fly at lobby!");
            return;
        }
        if (isset($this->pl->vsqueue[strtolower($sender->getName())])) {
            $max = 10;
            $cur = $this->pl->vsqueue[strtolower($sender->getName())];
            if (($diff = time() - $cur) < $max) {
                $left = $max - $diff;
                $this->sendMessage($sender, "§4[Error]§c Please wait §6$left §cmore seconds to use this command again!");
                return;
            }
            unset($this->pl->vsqueue[strtolower($sender->getName())]);
        }
        if ($this->pl->getServer()->hasOfflinePlayerData($pname) === null) {
            $this->sendMessage($sender, "§4[Error]§c That player never connected!");
            return;
        }
        if (($pp = $this->pl->getPermissionManager()) === null) {
            $this->sendMessage($sender, "§4[Error]§c Perms data not found on this server!");
            return;
        }
        $this->sendMessage($sender, "§6Searching....!");
        $perms = $pp->getMergedUserPermissions($pname);
        if (in_array("core.fly", $perms) or in_array("essentials.fly.use", $perms)) {
            $this->sendMessage($sender, "§a$pname §ehas access to permanent /fly (bought)!");
        } else {
            $this->pl->vsqueue[strtolower($sender->getName())] = time();
            $query = "https://minecraftpocket-servers.com/api/?object=votes&element=claim&key={ServerKey}&username={Username}";
            $res = curl_init(str_replace("{Username}", urlencode($pname), str_replace("{ServerKey}", GlobalConstants::VOTEAPI_KEY, $query)));
            curl_setopt($res, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($res, CURLOPT_SSL_VERIFYHOST, 2);
            curl_setopt($res, CURLOPT_FORBID_REUSE, 1);
            curl_setopt($res, CURLOPT_FRESH_CONNECT, 1);
            curl_setopt($res, CURLOPT_AUTOREFERER, true);
            curl_setopt($res, CURLOPT_FOLLOWLOCATION, true);
            curl_setopt($res, CURLOPT_HTTPHEADER, array("User-Agent: VoteReward"));
            curl_setopt($res, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($res, CURLOPT_TIMEOUT, 5);
            $return = curl_exec($res);
            curl_close($res);
            if ($return == "2") {
                $this->sendMessage($sender, "§a$pname §ehas access to temp /fly (voted under 24 hrs and claimed)!");
            } else {
                $this->sendMessage($sender, "§cPlayer doesnt have permission to use /fly (perm and temp both)");
            }
        }
    }

    public function cmdSearch(CommandSender $sender, string $pname): void
    {
        if ($this->pl->islobby) {
            $this->sendMessage($sender, "§4[Error]§c No premium commands at lobby!");
            return;
        }
        if (!$this->pl->getServer()->hasOfflinePlayerData($pname)) {
            $this->sendMessage($sender, "§4[Error]§c That player never connected!");
            return;
        }
        if (($pp = $this->pl->getPermissionManager()) === null) {
            $this->sendMessage($sender, "§4[Error]§c Perms data not found on this server!");
            return;
        }
        $perms = $pp->getMergedUserPermissions($pname);
        $allcmds = "";
        foreach (CmdSearch::COMMANDS as $id => $cmd) {
            if (is_array($cmd)) {
                foreach ($cmd as $c) {
                    if (in_array($c, $perms)) {
                        $allcmds .= $id . ", ";
                        break;
                    }
                }
            } else {
                if (in_array($cmd, $perms)) {
                    $allcmds .= $id . ", ";
                }
            }
        }
        $this->sendMessage($sender, "§aCommands access for $pname: §6" . substr($allcmds, 0, -2));
    }

    public function removePet(Player $player): void
    {
        if (Main::$type == "Skyblock") {
            $core = $this->pl->getServer()->getPluginManager()->getPlugin("Skyblock-Core");
            $core->removePlayerPet($player);
        }
    }

    public function sendAsyncAlias(CommandSender $sender, string $playerName, bool $writeFile = false): void
    {
        $id = Utils::randomPassword(6);
        $this->sendMessage($sender, "§aProcessing Alias data.... Might take couple of seconds!");
        if ($writeFile) $this->sendMessage($sender, "§fPlease go to this link after some time - [http://play.fallentech.io/alias/] to view the file and enter `$id` as password!");
        $closure = function (array $result) use ($sender, $playerName, $writeFile, $id): void {
            if ($sender instanceof Player and !$sender->isOnline()) return;

            if (isset($result["result"])) {
                if (!$writeFile && !$result["file"])
                    $this->sendMessage($sender, $result["result"]);
                else {
                    if (!$writeFile && $result["file"])
                        $this->sendMessage($sender, "§cSince alias had a long output it is converted to a file. Possible device id corruption. Link - [http://play.fallentech.io/alias/] Password - `$id`");
                    if (!Alias::pasteAliasData([
                        "id" => $id,
                        "alias" => TextFormat::clean($result["result"]),
                        "player" => $playerName,
                        "staff" => $sender->getName(),
                    ])) {
                        $this->sendMessage($sender, "§cError, Please run the command again!");
                        return;
                    }
                    $this->sendMessage($sender, "§aFile ready to view!");
                }
            }
        };

        $opwithcid = [];
        foreach ($this->pl->getServer()->getOnlinePlayers() as $player) {
            $extraData = $player->getNetworkSession()->getPlayerInfo()->getExtraData();
            $cid = $extraData["ClientRandomId"];
            $opwithcid[$player->getName()] = $cid;
        }

        $this->pl->getServer()->getAsyncPool()->submitTask(new AliasTask($sender->getName(), $playerName, $opwithcid, $closure));
    }

    public function permissionCheck(CommandSender $sender, string $staff, bool $allowop = false, bool $sendmsg = true): bool
    {
        if (!$this->pl->getStaffAPI()->$staff($sender->getName())) {
            if ($allowop) {
                if ($sender->hasPermission("core.staff")) {
                    return true;
                }
            }
            if ($sendmsg) $this->sendMessage($sender, "§4[Error]§c No permission!");
            return false;
        }
        return true;
    }

    public function sendListPages(CommandSender $sender, array $array, string $title, int $page = 1): void
    {
        $max = 8;
        ksort($array);
        if (($spliced = Utils::getSplicedArray($array, $page, $max)) === null) {
            $this->sendMessage($sender, "§4[Error]§e That page cannot be found.");
            return;
        }
        [$pages, $array] = $spliced;
        $str = TextFormat::DARK_GREEN . "-----------" . TextFormat::BOLD . TextFormat::AQUA . " [" . TextFormat::GREEN . $title . TextFormat::AQUA . "] " . TextFormat::RESET . TextFormat::DARK_GREEN . "-----------" . "\n§r";
        foreach ($array as $name => $data) {
            $str .= TextFormat::GREEN . "/$name - " . TextFormat::RESET . TextFormat::YELLOW . $data . "\n§r";
        }
        $sender->sendMessage($str . TextFormat::DARK_GREEN . "-----------------" . TextFormat::BOLD . TextFormat::AQUA . " [" . TextFormat::GREEN . "$page/$pages" . TextFormat::AQUA . "] " . TextFormat::RESET . TextFormat::DARK_GREEN . "-----------------");
    }

    public function sendMessage(CommandSender $sender, String $message): void
    {
        $sender->sendMessage(Main::PREFIX . TextFormat::GOLD . $message);
    }

	public function teleport(string $player_name, ?Vector3 $pos, ?string $world, ?float $yaw, ?float $pitch): void {
		$server = $this->pl->getServer();
		$nbt = $server->getOfflinePlayerData($player_name) ?? throw new InvalidArgumentException("Player data of $player_name does not exist");
		if ($pos !== null) {
			$nbt->setTag("Pos", new ListTag([
				new DoubleTag($pos->x),
				new DoubleTag($pos->y),
				new DoubleTag($pos->z)
			], NBT::TAG_Double));
		}
		if ($yaw !== null || $pitch !== null) {
			$rotation_tag = $nbt->getListTag("Rotation");
			$nbt->setTag("Rotation", new ListTag([
				new FloatTag($yaw ?? $rotation_tag?->get(0)->getValue() ?? 0.0),
				new FloatTag($pitch ?? $rotation_tag?->get(1)->getValue() ?? 0.0)
			], NBT::TAG_Float));
		}
		if ($world !== null) {
			$nbt->setString("Level", $world);
		}
		$server->saveOfflinePlayerData($player_name, $nbt);
	}

	public function getLocation(string $player_name, ?Vector3 &$pos, ?string &$world, ?float &$yaw, ?float &$pitch) : void{
		$server = $this->pl->getServer();
		$nbt = $server->getOfflinePlayerData($player_name) ?? throw new InvalidArgumentException("Player data of $player_name does not exist");
		$pos_tag = $nbt->getListTag("Pos");
		if($pos_tag !== null){
			$pos = new Vector3($pos_tag->get(0)->getValue(), $pos_tag->get(1)->getValue(), $pos_tag->get(2)->getValue());
		}
		$rotation_tag = $nbt->getListTag("Rotation");
		if($rotation_tag !== null){
			$yaw = $rotation_tag->get(0)->getValue();
			$pitch = $rotation_tag->get(1)->getValue();
		}
		$level_tag = $nbt->getTag("Level");
		if($level_tag instanceof StringTag){
			$world = $level_tag->getValue();
		}
	}


}