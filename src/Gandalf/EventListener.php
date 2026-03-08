<?php


namespace Gandalf;


use Gandalf\command\hunt\Disguise;
use Gandalf\data\CLog;
use Gandalf\event\CommandLoggedEvent;
use Gandalf\event\UsernameChangeEvent;
use Gandalf\task\async\JoinTask;
use JsonException;
use pocketmine\console\ConsoleCommandSender;
use pocketmine\entity\animation\ArmSwingAnimation;
use pocketmine\entity\effect\VanillaEffects;
use pocketmine\entity\Skin;
use pocketmine\event\block\BlockBreakEvent;
use pocketmine\event\block\BlockPlaceEvent;
use pocketmine\event\entity\EntityDamageByEntityEvent;
use pocketmine\event\entity\EntityDamageEvent;
use pocketmine\event\entity\EntityRegainHealthEvent;
use pocketmine\event\entity\EntityTeleportEvent;
use pocketmine\event\Listener;
use pocketmine\event\player\PlayerChangeSkinEvent;
use pocketmine\event\player\PlayerChatEvent;
use pocketmine\event\player\PlayerDropItemEvent;
use pocketmine\event\player\PlayerInteractEvent;
use pocketmine\event\player\PlayerJoinEvent;
use pocketmine\event\player\PlayerLoginEvent;
use pocketmine\event\player\PlayerMoveEvent;
use pocketmine\event\player\PlayerPreLoginEvent;
use pocketmine\event\player\PlayerQuitEvent;
use pocketmine\event\server\CommandEvent;
use pocketmine\event\server\DataPacketReceiveEvent;
use pocketmine\event\server\DataPacketSendEvent;
use pocketmine\network\mcpe\protocol\InventoryTransactionPacket;
use pocketmine\network\mcpe\protocol\LevelSoundEventPacket;
use pocketmine\network\mcpe\protocol\ProtocolInfo;
use pocketmine\network\mcpe\protocol\StartGamePacket;
use pocketmine\network\mcpe\protocol\types\LevelSoundEvent;
use pocketmine\player\GameMode;
use pocketmine\player\Player;
use pocketmine\player\XboxLivePlayerInfo;
use pocketmine\utils\TextFormat;

class EventListener implements Listener{

	private Main $plugin;

	public function __construct(Main $plugin){
		$this->plugin = $plugin;
		$plugin->getServer()->getPluginManager()->registerEvents($this, $plugin);
	}

	/**
	 * @param PlayerJoinEvent $event
	 *
	 * @priority MONITOR
	 */
	public function onJoin(PlayerJoinEvent $event) : void{
		$player = $event->getPlayer();

		if(!isset($this->plugin->defskin[$player->getName()])){
			if(!$this->plugin->getStaffAPI()->isSoftStaff($player->getName())){
				Utils::defSkin($player, false);
			}
		}else{
			Utils::defSkin($player);
		}

		$this->plugin->giveOp($player, $this->plugin->isInOpList($player->getName()));
	}

	public function onChange(PlayerChangeSkinEvent $event) : void{
		$player = $event->getPlayer();
		if(isset($this->plugin->defskin[$player->getName()])) $event->cancel();
		else{
			if(!$this->plugin->getStaffAPI()->isSoftStaff($player->getName())){
				$skin = $event->getNewSkin();
				try{
					$event->setNewSkin(new Skin($skin->getSkinId(), $skin->getSkinData(), $skin->getCapeData(), "geometry.Default", Main::$default_geometry));
				}catch(JsonException){
				}
			}
		}
	}

	public function onMove(PlayerMoveEvent $event) : void{
		if($this->plugin->islobby){
			if(isset($this->plugin->async[$event->getPlayer()->getName()])) $event->cancel();
		}
		if(isset($this->plugin->freeze[$event->getPlayer()->getName()])) $event->cancel();
	}

	/**
	 * @priority LOW
	 *
	 * @param PlayerInteractEvent $event
	 */
	public function onInteract(PlayerInteractEvent $event) : void{
		if($this->plugin->islobby){
			if(isset($this->plugin->async[$event->getPlayer()->getName()])) $event->cancel();
		}
	}

	/**
	 * @param PlayerChatEvent $event
	 *
	 * @priority MONITOR
	 */
	public function disguiseChat(PlayerChatEvent $event) : void{
		if($event->isCancelled()) return;
		$player = $event->getPlayer();
		if(isset($this->plugin->disguise[$player->getName()])){
			$disguise = $this->plugin->disguise[$player->getName()];
			$message = TextFormat::clean($event->getMessage());
			if(Main::$type == "Skyblock"){
				$event->setMessage("§l§f➼§r§7[§fGuest§7] §a$disguise §f> " . $message);
			}elseif(Main::$type == "UHC"){
				$event->setMessage("§l§7➼ §e7 §r§7Fighter §a$disguise §f>> " . $message);
			}elseif(Main::$type == "Factions"){
				$event->setMessage("§l§f➼§r§7[§7Member§7] §a$disguise §f> " . $message);
			}else{
				$event->setMessage("§7" . $disguise . " §l§7» §r§f" . $message);
			}
		}
	}

	public function onChat(PlayerChatEvent $event) : void{
		if($event->isCancelled()) return;
		$player = $event->getPlayer();

		if(isset($this->plugin->staffchat[$player->getName()])){
			foreach($this->plugin->getServer()->getOnlinePlayers() as $players){
				if($this->plugin->getStaffAPI()->isSoftStaff($players->getName()) or Main::isTrusted($players->getName())){
					$players->sendMessage("§l§a[§bSC§a]> §r§e{$player->getName()} §7§l» §r§6{$event->getMessage()}");
					$event->cancel();
				}
			}
			return;
		}
		if(isset(Main::$mute[strtolower($player->getName())])){
			$player->sendMessage(Main::PREFIX . "You are muted till restart by a Staff Member!");
			$event->cancel();
		}
	}

	/**
	 * @param BlockBreakEvent $event
	 *
	 * @priority LOWEST
	 */
	public function onBreak(BlockBreakEvent $event) : void{
		if($event->isCancelled()) return;
		$player = $event->getPlayer();
		if(isset($this->plugin->freeze[$player->getName()])) $event->cancel();
	}

	/**
	 * @param BlockPlaceEvent $event
	 *
	 * @priority LOWEST
	 */
	public function onPlace(BlockPlaceEvent $event) : void{
		if($event->isCancelled()) return;
		$player = $event->getPlayer();
		if(isset($this->plugin->freeze[$player->getName()])) $event->cancel();
	}

	/**
	 * @param EntityTeleportEvent $ev
	 *
	 * @priority LOWEST
	 */
	public function onTeleport(EntityTeleportEvent $ev) : void{
		if($ev->isCancelled()) return;
		$player = $ev->getEntity();
		if(!($player instanceof Player)) return;
		if(isset($this->plugin->freeze[$player->getName()])){
			$ev->cancel();
		}
	}

	/**
	 * @param EntityDamageEvent $event
	 *
	 * @priority MONITOR
	 * @handleCancelled
	 */
	public function onHurt(EntityDamageEvent $event) : void{
		$player = $event->getEntity();
		if($player instanceof Player){

			if(isset($this->plugin->disguise[$player->getName()])){
				Disguise::setDisguiseNametag($player, $this->plugin->disguise[$player->getName()], true);
				return;
			}

			if($event instanceof EntityDamageByEntityEvent){
				$damager = $event->getDamager();
				if($damager instanceof Player){
					if(isset($this->plugin->freeze[$damager->getName()])) $event->cancel();
				}
			}
		}
	}

	/**
	 * @param PlayerDropItemEvent $event
	 *
	 * @priority MONITOR
	 * @handleCancelled
	 */
	public function onDropItem(PlayerDropItemEvent $event) : void{
		$player = $event->getPlayer();
		if(isset($this->plugin->freeze[$player->getName()])) $event->cancel();
	}


	/**
	 * @param EntityDamageEvent $event
	 *
	 * @priority LOWEST
	 */
	public function glassesMode(EntityDamageEvent $event) : void{

		if(!$event instanceof EntityDamageByEntityEvent) return;

		$player = $event->getEntity();
		$damager = $event->getDamager();
		if(!$player instanceof Player or !$damager instanceof Player) return;

		if(!isset($this->plugin->glasses[$damager->getName()])) return;
		$event->cancel();

		$name = $player->getName();
		if($this->plugin->getStaffAPI()->isSoftStaff($name)){
			$damager->sendMessage("§c> Cannot glass Staff!");
			return;
		}
		$this->plugin->getFormfunc()->sendPlayerInfo($damager, $name);
		$damager->sendMessage("§e> Viewing §a$name");
	}

	/**
	 * @param CommandEvent $event
	 *
	 * @priority MONITOR
	 */
	public function onPreProcess(CommandEvent $event) : void{
		if($this->plugin->islobby){
			if(isset($this->plugin->async[$event->getSender()->getName()])) $event->cancel();
		}

		if($event->isCancelled()) return;
		$player = $event->getSender();

		$cmd = explode(' ', $event->getCommand());
		$commands = ["tell", "m", "msg", "whisper", "dm", "pm", "reply", "r", "w"];

		if(in_array(substr($cmd[0], 1), $commands)){
			if(isset(Main::$mute[strtolower($player->getName())])){
				$player->sendMessage(Main::PREFIX . "You are muted till restart by a Staff Member!");
				$event->cancel();
				return;
			}
			if(isset($cmd[1])){
				$trail = strtolower($cmd[0]);
				if(str_starts_with($trail, '/')){
					$players = $this->plugin->getServer()->getPlayerByPrefix(strtolower($cmd[1]));
					if($players instanceof Player){
						if(isset($this->plugin->disguise[$players->getName()])){
							$player->sendMessage(Main::FT_PREFIX . "§4[Error]§c That player is not online!");
							$event->cancel();
						}
					}
				}
			}
		}
	}

	/**
	 * @param CommandEvent $event
	 *
	 * @priority LOWEST
	 */
	public function preprocess(CommandEvent $event) : void{ // bug fix for usage of {/ command} to bypass
		$player = $event->getSender();
		$event->setCommand(preg_replace('/\s+/', ' ', $event->getCommand())); // replace multiple spaces to one
		$cm = explode(' ', $event->getCommand());
		$cmd = strtolower($cm[0]);
		if($cmd == '/' or $cmd == './'){
			$player->sendMessage("§cUsage: §6/command");
			$event->cancel();
			return;
		}
		if(str_starts_with($cmd, '/')){
			if(!Main::isTrusted($player->getName())){
				$command = strtolower(substr($cm[0], 1));
				$banned = ["help", "?"]; // bug fix for /help all commands!
				if(in_array($command, $banned)){
					$player->sendMessage("§cThat command is perm banned from usage. Use /helpme to see available player commands!");
					$event->cancel();
					return;
				}
			}
		}

		if(!Utils::isStringValid($event->getCommand())){
			$event->cancel();
			return;
		}

		if(!$this->plugin->getStaffAPI()->isSoftStaff($player->getName()) && count(Main::$bad_words) > 0){
			$newstr = strtolower(preg_replace("/[^A-Za-z0-9 ]/", '', TextFormat::clean($event->getCommand()))); // small and remove non alphanum chars
			preg_match_all('~\b' . implode('\b|\b', Main::$bad_words) . '\b~', preg_replace('~[.,?!]~', '', $newstr), $matches);
			if(count($matches[0]) > 0){
				$event->cancel();
				$player->sendMessage(Main::FT_PREFIX . "§4Your msg had bad words and was deleted. §cBypassing this filter will result in a ban!");
			}
		}

	}

	/**
	 * @param EntityRegainHealthEvent $event
	 *
	 * @priority MONITOR
	 */
	public function onEntityRegainHealth(EntityRegainHealthEvent $event) : void{
		$player = $event->getEntity();
		if($player instanceof Player){
			if(isset($this->plugin->disguise[$player->getName()])){
				Disguise::setDisguiseNametag($player, $this->plugin->disguise[$player->getName()], true);
			}
		}
	}

	public function onPreLogin(PlayerPreLoginEvent $event) : void{
		$player = $event->getPlayerInfo();

		if(isset($this->plugin->fkicks[strtolower($player->getUsername())])){
			$reason = $this->plugin->fkicks[strtolower($player->getUsername())];
			$event->setKickFlag(PlayerPreLoginEvent::KICK_FLAG_BANNED, Main::getGandalfMessage() . "\n§7You were kicked till next restart.\n§2Reason - §7`$reason`\n§2Discord - §7https://discord.fallentech.io");
		}
	}

	/**
	 * @param PlayerLoginEvent $event
	 *
	 * @priority LOWEST
	 */
	public function onLogin(PlayerLoginEvent $event) : void{

		$player = $event->getPlayer();
		$name = $player->getName();
		$extraData = $player->getNetworkSession()->getPlayerInfo()->getExtraData();

		$this->plugin->os[$name] = (int) $extraData["DeviceOS"];
		$this->plugin->model[$name] = (string) $extraData["DeviceModel"];

		if($this->plugin->islocal or !$this->plugin->islobby) return;

		$pinfo = $player->getNetworkSession()->getPlayerInfo();
		if(!$pinfo instanceof XboxLivePlayerInfo){
			$player->sendMessage("§cError: Please connect again or contact staff!");
			return;
		}

		$data = [
			"player" => $name,
			"cid" => $extraData["ClientRandomId"],
			"os" => $this->plugin->os[$name],
			"model" => $this->plugin->model[$name],
			"ip" => $player->getNetworkSession()->getIp(),
			"xuid" => $pinfo->getXuid() === "" ? "xuid" : $player->getXuid(),
			"locale" => $player->getLocale(),
			"did" => $extraData["DeviceId"],
			"ssid" => $extraData["SelfSignedId"] // weso tells me this is good to compare with
		];

		$closure = function(array $result) use ($player, $name) : void{

			if(!$player instanceof Player) return;
			if(!$player->isOnline()) return;

			$this->plugin->ips[$player->getNetworkSession()->getIp()] = null;

			if(isset($result['success'])){
				unset($this->plugin->async[$name]);
				$data = $result["success"];
				if($data['namechange'] !== null){
					$nc = $data['namechange'];
					$this->plugin->getLogger()->info(TextFormat::YELLOW . "{$nc['old']} username changed to {$nc['new']}");
					$ev = new UsernameChangeEvent($nc['old'], $nc['new'], $nc['xuid']);
					$ev->call();
				}
				if(($wcount = $data['warns']) > 0){
					$player->sendTitle("§4§lWarnings", "§cYou have §2$wcount §cwarning(s)\n§cDo §2/warnings §cto view", 20, 3 * 20, 20);
					$player->sendMessage("§cYou have §2$wcount §cwarning(s) on Fallentech!\n§cDo §2/warnings §cto view");
				}
			}elseif(isset($result['kick'])){
				if(isset($result['proxy'])) $this->plugin->ips[$player->getNetworkSession()->getIp()] = $result['proxy'];
				$player->kick($result["kick"]);
				$this->plugin->sendDiscordMessage("VPN Alert", "**{$player->getName()}** has been kicking for using a VPN!", Main::VPN_ALERT_WEBHOOK, "080808", false, "", true);

			}

		};

		$this->plugin->async[$player->getName()] = true;
		$this->plugin->getServer()->getAsyncPool()->submitTask(new JoinTask($data, $this->plugin->ips, $closure));

	}

	public function onJoinLog(PlayerJoinEvent $event) : void{
		$this->plugin->getConnector()->logRecord($event->getPlayer()->getName(), true);
	}

	public function onQuit(PlayerQuitEvent $event) : void{
		$player = $event->getPlayer();
		$name = $player->getName();

		$this->plugin->getConnector()->logRecord($name, false);

		if(isset($this->plugin->nvision[$name])){
			unset($this->plugin->nvision[$name]);
			$player->getEffects()->remove(VanillaEffects::NIGHT_VISION());
		}

		if(isset($this->plugin->disguise[$name])){
			unset($this->plugin->disguise[$name]);
			$player->setDisplayName($name);
		}

		if(isset($this->plugin->spectate[$name])){
			unset($this->plugin->spectate[$name]);
			$player->setGamemode(GameMode::SURVIVAL());
		}

		unset($this->plugin->skins[$name]);
		unset($this->plugin->glasses[$name]);
		unset($this->plugin->edit[$name]);
	}

	public function onCmdLogger(CommandLoggedEvent $event){
		CLog::record($event->getPlayer(), $event->getCommand(), substr($event->getMessage(), 0, 250), substr($event->getExtra(), 0, 250));
	}

	public function onDataSend(DataPacketSendEvent $event) : void{
		$packets = $event->getPackets();
		foreach($packets as $packet){
			if($packet::NETWORK_ID === LevelSoundEventPacket::NETWORK_ID and $packet instanceof LevelSoundEventPacket){
				if($packet->sound === LevelSoundEvent::ATTACK_NODAMAGE or $packet->sound === LevelSoundEvent::ATTACK_STRONG){
					$event->cancel();
				}
			}else if($packet::NETWORK_ID === StartGamePacket::NETWORK_ID && $packet instanceof StartGamePacket){
				$packet->levelSettings->muteEmoteAnnouncements = true;
			}
		}
	}

	/**
	 * @param DataPacketReceiveEvent $event
	 *
	 * @priority LOWEST
	 */
	public function onDataPacketReceive(DataPacketReceiveEvent $event) : void{
		$packet = $event->getPacket();
		$player = $event->getOrigin()->getPlayer();
		if($player !== null && $packet->pid() === LevelSoundEventPacket::NETWORK_ID && $packet instanceof LevelSoundEventPacket && $packet->sound === LevelSoundEvent::ATTACK_NODAMAGE){
			$player->broadcastAnimation(new ArmSwingAnimation($player));
		}
		if($packet->pid() === ProtocolInfo::INVENTORY_TRANSACTION_PACKET){
			/** @var InventoryTransactionPacket $packet */
			if(count($packet->trData->getActions()) > 640){
				$event->cancel();
				$ip = $event->getOrigin()->getIp();
				$name = $player->getName();
				$this->plugin->getFunctions()->ipban(new ConsoleCommandSender($this->plugin->getServer(), $this->plugin->getServer()->getLanguage()), "ipban", [$name, "abusing", "bugs"], true);
				$this->plugin->getServer()->getNetwork()->blockAddress($ip);
				$this->plugin->getLogger()->alert("Blocked '__nuke' attack from $ip");
			}
		}
	}

}