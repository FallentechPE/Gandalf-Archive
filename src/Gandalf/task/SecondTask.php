<?php


namespace Gandalf\task;


use Gandalf\Main;
use pocketmine\scheduler\Task;
use pocketmine\utils\TextFormat;

class SecondTask extends Task {
	private Main $plugin;

	public function __construct(Main $plugin) {
		$this->plugin = $plugin;
	}

	public function onRun(): void {

		$rtime = $this->plugin->rtime;
		if (($rtime % 60) === 0) {
			$this->plugin->getRedisConn()->getInfoUtils()->setExtraData(["rtime" => (int)($rtime / 60)]);
		}

		if ($rtime <= 10 && $rtime > 0) {
			$extra = ($rtime !== 1) ? "s" : "";
			$this->plugin->getServer()->broadcastMessage(Main::FT_PREFIX . TextFormat::GREEN . "Server restarting in " . TextFormat::RED . "$rtime " . TextFormat::GREEN . "second" . $extra . "...");
		} elseif ($rtime === 60) {
			$this->plugin->getServer()->broadcastMessage(Main::FT_PREFIX . TextFormat::RED . "Server is going to restart in 1 minute...!");
		} elseif ($rtime <= 0) {
			$this->plugin->shutdown();
		}

		--$this->plugin->rtime;

	}

}