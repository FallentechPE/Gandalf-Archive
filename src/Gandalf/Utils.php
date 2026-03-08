<?php


namespace Gandalf;


use Exception;
use pocketmine\entity\Skin;
use pocketmine\player\Player;
use pocketmine\utils\Binary;

class Utils {

	public const ALLOWED_CHARS = " QWERTYUIOPASDFGHJKLZXCVBNMqwertyuiopasdfghjklzxcvbnm1234567890.:,;-_|!/?§~@`<>#$%^&*()+={}[]'\"";

	public static function signedValidate(int $int): int {
		return $int < 1 ? 0 : $int;
	}

	public static function randomPassword(int $length): string {
		$alphabet = "abcdefghjkmnopqrstuwxyzABCDEFGHJKMNOPQRSTUWXYZ0123456789";
		return substr(str_shuffle($alphabet), 0, $length);
	}

	public static function getSplicedArray(array $all, int $page, int $max): ?array {
		$total = count($all);
		$pages = (int)ceil($total / $max);
		if ($page > $pages || $page < 1) {
			return null;
		}
		$offset = ($page - 1) * $max;
		return [$pages, array_slice($all, $offset, $max)];
	}

	public static function timeValidate(string $alphtype, string $numtime): ?array {
		$numtime = self::numValidate($numtime);
		if ($numtime === null) {
			return null;
		}
		switch ($alphtype) {
			case "mn":
				if ($numtime < 1 || $numtime > 60) return null;
				$str = "$numtime minutes";
				$minutes = $numtime;
				break;

			case "hr":
				if ($numtime < 1 || $numtime > 24) return null;
				$str = "$numtime hours";
				$minutes = $numtime * 60;
				break;

			case "dy":
				if ($numtime < 1 || $numtime > 30) return null;
				$str = "$numtime days";
				$minutes = $numtime * 24 * 60;
				break;

			default:
				return null;
		}

		return [$str, $minutes];
	}

	public static function numValidate(mixed $number): ?int {
		return (is_numeric($number) && $number >= 1) ? (int)$number : null;
	}

	public static function writeString(string $str, string &$datastream): void {
		$datastream .= Binary::writeShort(strlen($str)) . $str;
	}

	public static function getOS(int $id): string {
		return match ($id) {
			1 => "Android",
			2 => "IOS",
			3 => "OSX",
			4 => "Amazon",
			5 => "GearVR",
			6 => "HoloLens",
			7 => "Win10",
			8 => "Win32",
			9 => "Dedicated",
			10 => "TVOS",
			11 => "PS4",
			12 => "Nintendo",
			13 => "XBOX",
			14 => "WinPhone",
			default => "N/A",
		};
	}

	public static function isStringValid(string $string): bool {
		return strspn($string, self::ALLOWED_CHARS) === strlen($string);
	}

	public static function defSkin(Player $player, bool $default = true): void {
		try {
			if ($default) {
				$skinData = str_repeat(@random_bytes(3) . "\xff", 2048);
				$player->setSkin(new Skin("Standard_Custom", $skinData, ''));
			} else {
				$skin = $player->getSkin();
				$player->setSkin(new Skin(
					$skin->getSkinId(),
					$skin->getSkinData(),
					$skin->getCapeData(),
					"geometry.Default",
					Main::$default_geometry
				));
			}
			$player->sendSkin();
		} catch (Exception $e) {
			Main::getInstance()->getLogger()->error($e->getMessage());
		}
	}

	public static function traceIP(string $ip): ?array {
		$url = "http://api.ipstack.com/$ip?access_key=" . GlobalConstants::IPSTACK_KEY;
		$result = self::jsonCurl($url);
		$success = !($result["success"] ?? null); // yea this is terrible code gpt didnt even write this i did
		if (!$success) {
			return null;
		}
		$latitude = $result["latitude"] ?? null;
		$longitude = $result["longitude"] ?? null;
		if ($latitude === null || $longitude === null) {
			return null;
		}
		$url2 = "http://api.timezonedb.com/v2.1/get-time-zone?key=" . GlobalConstants::TIMEZONE_KEY . "&format=json&by=position&lat=$latitude&lng=$longitude";
		$result2 = self::jsonCurl($url2);
		return (isset($result2) && $result2["status"] !== "FAILED") ? [$result, $result2] : null;
	}

	public static function jsonCurl(string $url): ?array {
		$curl = curl_init($url);
		if ($curl === false) return null;
		curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
		$data = curl_exec($curl);
		curl_close($curl);
		if ($data === false) return null;
		return json_decode((string)$data, true);
	}

}