<?php

namespace Gandalf;

use Closure;
use DateTime;
use Exception;
use FallenCore\FallenCore;
use fallentech\pmmp\redisconnector\RedisConnector;
use Gandalf\command\CommandFactory;
use Gandalf\command\Functions;
use Gandalf\data\BadWord;
use Gandalf\data\MySQL;
use Gandalf\task\async\SendDiscord;
use Gandalf\task\async\SendDiscordFile;
use Gandalf\task\SecondTask;
use JsonException;
use PermsX\PermsAPI;
use pocketmine\command\Command;
use pocketmine\command\CommandSender;
use pocketmine\permission\DefaultPermissions;
use pocketmine\player\Player;
use pocketmine\plugin\Plugin;
use pocketmine\plugin\PluginBase;
use pocketmine\Server;
use pocketmine\utils\Config;
use pocketmine\utils\TextFormat;
use pocketmine\world\generator\Flat;
use pocketmine\world\generator\FlatGeneratorOptions;
use pocketmine\world\generator\GeneratorManager;
use pocketmine\world\generator\InvalidGeneratorOptionsException;
use Staff\Main as SM;
use Staff\StaffAPI;

class Main extends PluginBase {

	private static Main $object;
	private Functions $func;
	private FormFunctions $formfunc;
	public bool $islobby = false;
	public bool $loaded = false;
	public bool $islocal = false;
	public bool $sendDiscord = true;
	public bool $isProd = true;
	public bool $restarting = false;
	public array $report = [];
	public array $skins = [];
	public array $os = [];
	public array $model = [];
	public array $ips = [];
	public array $async = [];
	public array $defskin = [];
	public array $freeze = [];
	public array $staffchat = [];
	public array $vsqueue = [];
	public array $disguise = [];
	public array $spectate = [];
	public array $nvision = [];
	public array $edit = [];
	public array $glasses = [];
	public array $ops = [];
	public static array $mute = [];
	public static array $bad_words = [];
	public array $fkicks = [];
	public static string $servername = "";
	public static string $type = "";
	public static string $default_geometry = "";
	public int $rtime = 0;
	public Config $opConfig;
	private ?Connector $connector = null;

	public const PREFIX = "§7[§2Gandalf§7]§r§c> ";
	public const FT_PREFIX = "§a§l[§bFT§a]>§r§c ";
	public const REPORTER_WEBHOOK = "https://discord.com/api/webhooks/";
	public const LOG_WEBHOOK = "https://discord.com/api/webhooks/";
	public const BUILD_WEBHOOK = "https://discord.com/api/webhooks/";
	public const PLAYER_REPORT_WEBHOOK = "https://discord.com/api/webhooks/";
	public const CRASH_REPORT_WEBHOOK = "https://discord.com/api/webhooks/";
	public const VPN_ALERT_WEBHOOK = "https://discord.com/api/webhooks/";

	public static function getInstance(): Main {
		return self::$object;
	}

	public function onLoad(): void {
		$cmds = ["pardon", "op", "unban", "tp", "ban", "kick", "list", "deop", "ban-ip", "pardon-ip", "banlist"]; // "timings"
		foreach ($cmds as $c) {
			$cmd = $this->getServer()->getCommandMap()->getCommand($c);
			if ($cmd instanceof Command) $this->getServer()->getCommandMap()->unregister($cmd);
		}
		$this->registerEmptyWorldGenerator();
		self::$object = $this;
	}

	public function onEnable(): void {
		$this->loadConfig();
		$this->initialize();
		$this->checkOps();
		$this->setDatabase();
		$this->setBadWords();
		$this->setFunctions();
		$this->setEventListener();
		$this->registerCommands();
		$this->loaded = true;
		$this->getLogger()->info(TextFormat::GREEN . "Enabled!");
	}

	public function onDisable(): void {
		$this->restarting();
		$this->broadcastTransfer();
//        foreach ($this->getServer()->getOnlinePlayers() as $player) {
//            $player->transfer("play.fallentech.io", "19132", "Transferring to lobby");
//        }
		$this->reportIfServerCrash();
		$this->closeDatabase();
	}

	private function registerEmptyWorldGenerator(): void {
		$closure = Closure::fromCallable(function(string $preset): ?InvalidGeneratorOptionsException {
			if ($preset === "") {
				return null;
			}
			try {
				FlatGeneratorOptions::parsePreset($preset);
				return null;
			} catch (InvalidGeneratorOptionsException $e) {
				return $e;
			}
		});
		GeneratorManager::getInstance()->addGenerator(Flat::class, "emptyworld", $closure);
		GeneratorManager::getInstance()->addGenerator(Flat::class, "void", $closure);
	}

	private function reportIfServerCrash(): void {
		$folder = $this->getServer()->getDataPath() . "crashdumps/";
		if (($files = glob($folder . "*.log")) === false) return;
		$files = array_combine($files, array_map("filemtime", $files));
		arsort($files);
		$latest_file = key($files);
		if (!is_string($latest_file)) return;

		if (($diff = time() - $files[$latest_file]) >= 0 && $diff <= 4) { # crash detection workaround. pm is very annoying
			if ($this->isProd)
				$this->sendDiscordFile($latest_file, self::CRASH_REPORT_WEBHOOK, "<@&843904884943880193> :loudspeaker:", true);
			else
				$this->sendDiscordFile($latest_file, self::CRASH_REPORT_WEBHOOK, "<@&843906797408354354> :loudspeaker:", true);
		}
	}

	public function sendDiscordFile(string $file_path, string $webhook, string $content = "", bool $addServer = false): void {
		if (!$this->sendDiscord) return;
		if ($addServer) {
			$sname = $this->getLobbyNo() ?? self::$servername;
			if ($sname === 'UHC-') $sname = 'Practice-';
			$content .= "\nServer - " . $sname;
		}
		$curlopts = [
			"content" => $content
		];
		$this->getServer()->getAsyncPool()->submitTask(new SendDiscordFile($webhook, serialize($curlopts), $file_path));
	}

	public function backDiscord(array $result, string $type): void {
		$success = $result["success"] ?? null;
		if (is_null($success) or !$success) {
			$this->getLogger()->error("§cSending to Discord failed!");
			$this->getLogger()->error("§cDiscord Error Dump - " . print_r($result, true));
			if ($type === "crash") {
				$this->sendDiscordMessage("Server crash", "Crashed but couldnt attach crashdump file, please check crashdump folder.\nDiscord error - " . print_r($result, true), self::CRASH_REPORT_WEBHOOK, "FF5733", true, "<@&843904884943880193> :loudspeaker:");
			}
		}
	}

	public function sendDiscordMessage(string $title, string $msg, string $webhook, string $hex, bool $addServer = false, string $content = "", bool $addMotd = false): void {
		if (!$this->sendDiscord) return;
		if ($addServer) {
			$sname = $this->getLobbyNo() ?? self::$servername;
			if ($sname === 'UHC-') $sname = 'Practice-';
			$msg .= "\nServer - " . $sname;
		}
		if ($addMotd) $msg .= "\nServer - " . TextFormat::clean(Server::getInstance()->getMotd());
		$curlopts = [
			"embeds" => [["title" => $title, "description" => $msg, "color" => hexdec($hex)]],
			"content" => $content
		];
		$this->getServer()->getAsyncPool()->submitTask(new SendDiscord($webhook, serialize($curlopts)));
	}

	public function setBadWords(): void {
		self::$bad_words = array_map("current", BadWord::getAll());
	}

	public function closeDatabase(): void {
		MySQL::closeAll();
		$this->connector->closeConnection();
	}

	public function getConnector(): Connector {
		return $this->connector;
	}

	public function initialize(): void {
		$this->islocal = $this->getConfig()->get("local");
		$this->sendDiscord = $this->getConfig()->get("send-discord");
		$this->isProd = $this->getConfig()->get("prod", true);
		$this->islobby = $this->getServer()->getPluginManager()->getPlugin("FallenCore") instanceof Plugin;
		$this->rtime = $this->getConfig()->get("restart-time") * 60;
		$this->getScheduler()->scheduleRepeatingTask(new SecondTask($this), 20);
		self::$servername = $this->getServerName();
		self::$type = $this->getServerName(false);
	}

	public function setFunctions(): void {
		$this->func = new Functions($this);
		$this->formfunc = new FormFunctions($this);
	}

	public function getFormfunc(): FormFunctions {
		return $this->formfunc;
	}

	public function getRedisConn(): RedisConnector {
		return RedisConnector::getInstance();
	}

	public function broadcastTransfer(): void {
		foreach ($this->getServer()->getOnlinePlayers() as $player) {
			$this->transferToLobby($player);
		}
	}

	public function kickPlayer(string $playerName, string $reason): void {
		if ($this->islocal) return;
		if (($player = $this->getServer()->getPlayerExact($playerName)) !== null)
			$player->kick($reason);
	}

	public function restarting(): void {
		$this->restarting = true;
	}

	public function shutdown(): void {
		$this->restarting();
		$this->broadcastTransfer();
		$this->getServer()->shutdown();
	}

	public function getLobbyNo(): ?string {
		if ($this->islobby) return FallenCore::$lobbyNo ?? "lobby";
		else return null;
	}

	public function transferToLobby(Player $player): void {
		$player->transfer("", "19132");
		$this->getLogger()->info("§a" . $player->getName() . " §eis transferring to lobby!");
	}

	public function getPlayerOS(string $name): string {
		return isset($this->os[$name]) ? Utils::getOS($this->os[$name]) : "N/A";
	}

	public function getFunctions(): Functions {
		return $this->func;
	}

	public function setEventListener(): void {
		new EventListener($this);
	}

	public function setDatabase(): void {
		new MySQL($this);
		$this->connector = new Connector($this);
	}

	public function registerCommands(): void {
		$cf = new CommandFactory($this);
		$cf->init();
	}

	public static function isTrusted(string $name): bool {
		return in_array(strtolower($name), ["infern101", "dr derpwhiskers", "joshy3282"], true);
	}

	public static function getGandalfMessage(): string {
		return self::PREFIX . "You shall not pass!";
	}


	public static function getTimeStr(int $secs, bool $sendsecs = false): string {
		try {
			$dtF = new DateTime('@0');
			$dtT = new DateTime("@$secs");
			return $sendsecs ? $dtF->diff($dtT)->format('%ad %hh %im %ss') : $dtF->diff($dtT)->format('%ad %hh %im');
		} catch (Exception) {
			return "null";
		}
	}

	public function getServerName(bool $type = true): string {
		$str = $this->getLobbyNo();
		/** @var \Common\Main $plugin */
		$plugin = $this->getServer()->getPluginManager()->getPlugin("Common");
		if ($plugin instanceof Plugin) {
			$str = $plugin->server;
			if ($type) {
				$str .= "-" . TextFormat::clean($plugin->sbtype);
			}
		}
		return $str;
	}

	public function getCoreName(): string {
		/** @var \Common\Main $plugin */
		$plugin = $this->getServer()->getPluginManager()->getPlugin("Common");
		if ($plugin instanceof Plugin) {
			return $plugin->config->get("core-name");
		}
		return "null";
	}

	public function getCore(): ?Plugin {
		return $this->getServer()->getPluginManager()->getPlugin($this->getCoreName());
	}

	public function loadConfig(): void {
		$this->saveDefaultConfig();
		$this->saveResource('default_geometry.json', true);
		$this->saveResource('workers.json');
		self::$default_geometry = (string)file_get_contents($this->getDataFolder() . 'default_geometry.json');
	}

	public function getStaffAPI(): StaffAPI {
		return SM::getInstance()->getApi();
	}

	public function getPermissionManager(): ?PermsAPI {
		return $this->getServer()->getPluginManager()->getPlugin("PermsX")->getApi();
	}

	private function checkOps(): void {
		$this->opConfig = new Config($this->getDataFolder() . "workers.json", Config::JSON);
		$this->ops = $this->opConfig->getAll();
	}

	public function setOp(string $playerName, bool $give): void {
		if (($player = $this->getServer()->getPlayerExact($playerName)) !== null)
			$this->giveOp($player, $give);
		if ($give) $this->ops[] = strtolower($playerName);
		else unset($this->ops[array_search(strtolower($playerName), $this->ops, true)]);
		$this->opConfig->setAll($this->ops);
		try {
			$this->opConfig->save();
		} catch (JsonException) {
		}
	}

	public function giveOp(Player $player, bool $give): void {
		$player->addAttachment($this, DefaultPermissions::ROOT_OPERATOR, $give);
	}

	public function hasOp(CommandSender $sender): bool {
		return $sender->hasPermission(DefaultPermissions::ROOT_OPERATOR);
	}

	public function isInOpList(string $playerName): bool {
		return (in_array(strtolower($playerName), $this->ops, true));
	}

}