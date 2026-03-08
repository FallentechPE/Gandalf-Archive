<?php


namespace Gandalf\task\async;

use Closure;
use Gandalf\data\CIDBan;
use Gandalf\data\DIDBan;
use Gandalf\data\IPBan;
use Gandalf\data\MySQL;
use Gandalf\data\PermBan;
use Gandalf\data\Tempban;
use Gandalf\Main;
use mysqli;
use pmmp\thread\ThreadSafeArray;
use pocketmine\scheduler\AsyncTask;

class ResetBansTask extends AsyncTask {

	private mixed $config;
	private string $server;
	private bool $blacklist, $chargeback;

	public function __construct(bool $blacklist, bool $chargeback, Closure $closure) {
		$this->config = ThreadSafeArray::fromArray(MySQL::$config);
		$this->server = ThreadSafeArray::fromArray(Main::$servername);
		$this->blacklist = $blacklist;
		$this->chargeback = $chargeback;
		$this->storeLocal("1", $closure);
	}

	public function onRun(): void {
		$db = new mysqli($this->config['host'], $this->config['user'], $this->config['pass'], $this->config['dbname']);

		Tempban::reset($db, $this->server, $this->blacklist, $this->chargeback);
		PermBan::reset($db, $this->server, $this->blacklist, $this->chargeback);
		CIDBan::reset($db, $this->server, $this->blacklist, $this->chargeback);
		DIDBan::reset($db, $this->server, $this->blacklist, $this->chargeback);
		IPBan::reset($db, $this->server, $this->blacklist, $this->chargeback);

		$db->close();
	}

	public function onCompletion(): void {
		if (($closure = $this->fetchLocal("1")) === null) return;
		$closure($this->getResult());
	}


}