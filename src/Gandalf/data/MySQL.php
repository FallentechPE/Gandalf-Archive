<?php


namespace Gandalf\data;


use Exception;
use Gandalf\Main;
use mysqli;
use mysqli_sql_exception;
use pocketmine\Server;

class MySQL {

	public static mixed $config;
	public static ?mysqli $db = null;
	public static ?mysqli $db2 = null;
	public static ?mysqli $db3 = null;

	public function __construct(Main $plugin) {
		self::$config = $plugin->getConfig()->get("database");
		mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
		self::initAll();
	}

	public static function initAll(): void {
		self::init();
		self::init2();
		self::init3();
	}

	public static function initDb(&$db, string $dbname): void {
		Server::getInstance()->getLogger()->info("Connecting to db $dbname...");
		$db = new mysqli(self::$config['host'], self::$config['user'], self::$config['pass']);
		if ($db->connect_errno) {
			self::error();
			return;
		}
		try {
			$db->select_db($dbname);
		} catch (mysqli_sql_exception) {
			if ($db->query("CREATE DATABASE " . $dbname) === false) {
				self::error();
				return;
			}
			$db->select_db($dbname);
		}
	}

	public static function closeAll(): void {
		if (self::$db instanceof mysqli) self::$db->close();
		if (self::$db2 instanceof mysqli) self::$db2->close();
		if (self::$db3 instanceof mysqli) self::$db3->close();
	}

	public static function error(): void {
		Server::getInstance()->getLogger()->error("§cDatabase Init Error!");
		Server::getInstance()->shutdown();
	}

	public static function ping(): void {
		self::pingDb(self::$db, self::$config["dbname"]);
	}

	public static function ping2(): void {
		self::pingDb(self::$db2, self::$config["db2name"]);
	}

	public static function ping3(): void {
		self::pingDb(self::$db3, self::$config["db3name"]);
	}

	public static function pingDb(&$db, string $dbname): void {
		if ($db instanceof mysqli) {
			try {
				if ($db->ping() === false) {
					self::initDb($db, $dbname);
				}
			} catch (Exception) {
				self::initDb($db, $dbname);
			}
		}
	}

	public static function init3(): void {
		self::initDb(self::$db3, self::$config["db3name"]);
		$queries = [
			"CREATE TABLE IF NOT EXISTS skin(
                name VARCHAR(16) NOT NULL,
                sid VARCHAR(100) NOT NULL,
                sdata MEDIUMBLOB NOT NULL,
                cape MEDIUMBLOB NOT NULL,
                gname VARCHAR(100) NOT NULL,
                gdata MEDIUMBLOB NOT NULL,
                PRIMARY KEY(name)
            );",
		];
		foreach ($queries as $sql) self::tableQuery(self::$db3, $sql);
	}

	public static function init2(): void {
		self::initDb(self::$db2, self::$config["db2name"]);
		$queries = [
			"CREATE TABLE IF NOT EXISTS lastseen(
                player VARCHAR(100) NOT NULL,
                status VARCHAR(20) NOT NULL,
                server VARCHAR(25) NOT NULL,
                stamp VARCHAR(50) NOT NULL,
                PRIMARY KEY(player, server)
            );",
		];
		foreach ($queries as $sql) self::tableQuery(self::$db2, $sql);
	}

	public static function init(): void {
		self::initDb(self::$db, self::$config["dbname"]);
		$queries = [
			"CREATE TABLE IF NOT EXISTS entry(
                id INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
                player VARCHAR(100) NOT NULL,
                xuid VARCHAR(150) NOT NULL,
                locale VARCHAR(25) NOT NULL,
                stamp VARCHAR(50) NOT NULL,
                PRIMARY KEY(id)
            );",
			"CREATE TABLE IF NOT EXISTS logs(
                id INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
                player VARCHAR(100) NOT NULL,
                staff VARCHAR(100) NOT NULL,
                logtype VARCHAR(30) NOT NULL,
                message VARCHAR(500) NOT NULL,
                stamp VARCHAR(50) NOT NULL,
                fid INT(11) UNSIGNED NOT NULL,
                server VARCHAR(50) NOT NULL,
                PRIMARY KEY(id)
            );",
			"CREATE TABLE IF NOT EXISTS tempban(
                id INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
                player VARCHAR(100) NOT NULL,
                reason VARCHAR(100) NOT NULL,
                displaybanner VARCHAR(100) NOT NULL,
                realbanner VARCHAR(100) NOT NULL,
                until VARCHAR(50) NOT NULL,
                server VARCHAR(50) NOT NULL,
                PRIMARY KEY(id)
            );",
			"CREATE TABLE IF NOT EXISTS permban(
                id INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
                player VARCHAR(100) NOT NULL,
                reason VARCHAR(100) NOT NULL,
                displaybanner VARCHAR(100) NOT NULL,
                realbanner VARCHAR(100) NOT NULL,
                server VARCHAR(50) NOT NULL,
                PRIMARY KEY(id)
            );",
			"CREATE TABLE IF NOT EXISTS warning(
                id INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
                player VARCHAR(100) NOT NULL,
                reason VARCHAR(100) NOT NULL,
                staff VARCHAR(100) NOT NULL,
                stamp VARCHAR(50) NOT NULL,
                server VARCHAR(50) NOT NULL,
                PRIMARY KEY(id)
            );",
			"CREATE TABLE IF NOT EXISTS ipban(
                id INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
                player VARCHAR(100) NOT NULL,
                ip VARCHAR(150) NOT NULL,
                reason VARCHAR(100) NOT NULL,
                displaybanner VARCHAR(100) NOT NULL,
                realbanner VARCHAR(100) NOT NULL,
                server VARCHAR(50) NOT NULL,
                PRIMARY KEY(id)
            );",
			"CREATE TABLE IF NOT EXISTS cidban(
                id INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
                player VARCHAR(100) NOT NULL,
                cid VARCHAR(150) NOT NULL,
                reason VARCHAR(100) NOT NULL,
                displaybanner VARCHAR(100) NOT NULL,
                realbanner VARCHAR(100) NOT NULL,
                server VARCHAR(50) NOT NULL,
                PRIMARY KEY(id)
            );",
			"CREATE TABLE IF NOT EXISTS didban(
                id INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
                player VARCHAR(100) NOT NULL,
                did VARCHAR(150) NOT NULL,
                reason VARCHAR(100) NOT NULL,
                displaybanner VARCHAR(100) NOT NULL,
                realbanner VARCHAR(100) NOT NULL,
                server VARCHAR(50) NOT NULL,
                PRIMARY KEY(id)
            );",
			"CREATE TABLE IF NOT EXISTS alias(
                id INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
                cid VARCHAR(150) NOT NULL,
                player VARCHAR(100) NOT NULL,
                times INT(11) UNSIGNED DEFAULT 1,
                os INT(11) UNSIGNED DEFAULT 0,
                model VARCHAR(100) NOT NULL,
                ip VARCHAR(150) NOT NULL,
                stamp VARCHAR(50) NOT NULL,
                lastseen VARCHAR(50) DEFAULT NULL,
                did VARCHAR(150) NOT NULL,
                ssid VARCHAR(150) NOT NULL,
                PRIMARY KEY(id)
            );",
			"CREATE TABLE IF NOT EXISTS alias_data(
                id VARCHAR(10) NOT NULL,
                alias LONGTEXT NOT NULL,
                player VARCHAR(100) NOT NULL,
                staff VARCHAR(100) NOT NULL,
                viewed INT(2) DEFAULT 0,
                created VARCHAR(50) NOT NULL,
                viewed_at VARCHAR(50) DEFAULT NULL,
                PRIMARY KEY(id)
            );",
			"CREATE TABLE IF NOT EXISTS bypass(
                id INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
                player VARCHAR(100) NOT NULL,
                reason VARCHAR(100) NOT NULL,
                staff VARCHAR(100) NOT NULL,
                PRIMARY KEY(id)
            );",
			"CREATE TABLE IF NOT EXISTS offense(
                player VARCHAR(100) NOT NULL,
                offenses INT UNSIGNED DEFAULT 0,
                PRIMARY KEY(player)
            );",
			"CREATE TABLE IF NOT EXISTS bad_word(
                word VARCHAR(100) NOT NULL,
                staff VARCHAR(100) NOT NULL,
                PRIMARY KEY(word)
            );",
			"CREATE TABLE IF NOT EXISTS edit(
                staff VARCHAR(100) NOT NULL,
                PRIMARY KEY(staff)
            );",
			"CREATE TABLE IF NOT EXISTS commandlogs(
                id INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
                player VARCHAR(100) NOT NULL,
                command VARCHAR(30) NOT NULL, 
                message VARCHAR(500) NOT NULL, 
                extra VARCHAR(500) NOT NULL,
                stamp VARCHAR(50) NOT NULL,
                server VARCHAR(50) NOT NULL,
                PRIMARY KEY(id)
            );",
		];
		foreach ($queries as $sql) self::tableQuery(self::$db, $sql);
	}

	public static function tableQuery(mysqli $db, string $sql): void {
		if ($db->query($sql) === false) {
			Server::getInstance()->getLogger()->error("Error creating table: " . $db->error);
		}
	}

}