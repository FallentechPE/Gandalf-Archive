<?php


namespace Gandalf\data;


class Logger {

	public static function get(string $name): ?array {
		MySQL::ping2();
		$stmt = MySQL::$db2->prepare("SELECT * FROM lastseen WHERE player=?;");
		if ($stmt === false) echo MySQL::$db2->error;
		$stmt->bind_param("s", $name);
		$stmt->execute();
		$res = $stmt->get_result();
		$stmt->close();
		return $res->num_rows === 0 ? null : $res->fetch_all(MYSQLI_ASSOC);
	}

}