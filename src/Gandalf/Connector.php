<?php


namespace Gandalf;


use poggit\libasynql\DataConnector;
use poggit\libasynql\libasynql;

class Connector {

	private Main $plugin;
	private DataConnector $connection;

	public function __construct(Main $plugin) {
		$this->plugin = $plugin;
		$this->setConnection();
	}

	public function setConnection(): void {
		$db = $this->plugin->getConfig()->get("database");
		$array = [
			"type" => "mysql",
			"mysql" => [
				"host" => $db["host"],
				"username" => $db["user"],
				"password" => $db["pass"],
				"schema" => $db["db2name"],
			],
			"worker-limit" => 4
		];
		$this->connection = libasynql::create($this->plugin, $array, ['mysql' => 'mysql.sql']);
	}

	public function closeConnection(): void {
		if (isset($this->connection)) {
			$this->connection->waitAll();
			$this->logoff();
			$this->connection->waitAll();
			$this->connection->close();
		}
	}

	public function logRecord(string $player, bool $online): void {
		$stamp = (string)time();
		$status = $online ? "ON" : "OFF";
		$server = $this->plugin->getLobbyNo() ?? Main::$servername;
		$server = str_replace("UHC", "Practice", $server);
		$this->connection->executeGeneric("logger.record", ["player" => $player, "status" => $status, "server" => $server, "stamp" => $stamp]);
	}

	public function logoff(): void {
		$server = $this->plugin->getLobbyNo() ?? Main::$servername;
		$server = str_replace("UHC", "Practice", $server);
		$this->connection->executeGeneric("logger.logoff", ["server" => $server]);
	}

}