<?php


namespace Gandalf\task\async;


use Closure;
use Gandalf\data\Alias;
use Gandalf\data\CIDBan;
use Gandalf\data\DIDBan;
use Gandalf\data\Entry;
use Gandalf\data\IPBan;
use Gandalf\data\MySQL;
use Gandalf\data\PermBan;
use Gandalf\data\Proxy;
use Gandalf\data\Tempban;
use Gandalf\data\Warning;
use Gandalf\GlobalConstants;
use Gandalf\ProxyAPI;
use mysqli;
use pmmp\thread\ThreadSafeArray;
use pocketmine\scheduler\AsyncTask;

class JoinTask extends AsyncTask {

	private ThreadSafeArray $data;
	private ThreadSafeArray $ips;
	private ThreadSafeArray $config;
	public const PROXY_CHECK = true;

	public function __construct(array $data, array $ips, Closure $closure) {
		$this->data = ThreadSafeArray::fromArray($data);
		$this->ips = ThreadSafeArray::fromArray($ips);
		$this->config = ThreadSafeArray::fromArray(MySQL::$config);
		$this->storeLocal("1", $closure);
	}

	public function onRun(): void {
		$db = new mysqli($this->config['host'], $this->config['user'], $this->config['pass'], $this->config['dbname']);

		$namecheck = Entry::checkPlayer($db, $this->data); // username change + register

		if (($data = self::proxyCheck($db, $this->data['player'], $this->data['ip'], $this->ips)) !== null) {
			$this->setResult(["kick" => Proxy::getKickMessage($data), "proxy" => $data]);
		} elseif (($data = PermBan::loginCheck($db, $this->data['player'])) !== null) {
			$this->setResult(["kick" => PermBan::getKickMessage($data)]);
		} elseif (($data = Tempban::loginCheck($db, $this->data['player'])) !== null) {
			$this->setResult(["kick" => Tempban::getKickMessage($data, Tempban::checkTimer($data, true))]);
		} elseif (($data = CIDBan::loginCheck($db, $this->data['player'], $this->data['cid'])) !== null) {
			$this->setResult(["kick" => CIDBan::getKickMessage($data)]);
		} elseif (($data = IPBan::loginCheck($db, $this->data['player'], $this->data['ip'])) !== null) {
			$this->setResult(["kick" => IPBan::getKickMessage($data)]);
		} elseif (($data = DIDBan::loginCheck($db, $this->data['player'], $this->data['did'])) !== null) {
			$this->setResult(["kick" => DIDBan::getKickMessage($data)]);
		} else {
			Alias::captureData($db, $this->data);
			$warns = Warning::getWarns($this->data['player'], $db) ?? [];
			$this->setResult(["success" => ["warns" => count($warns), "namechange" => $namecheck]]);
		}

		$db->close();
	}

	public static function proxyCheck(mysqli $db, $player, $ip, $ips): ?array {
		if (!self::PROXY_CHECK) return null;
		if (Proxy::loginBypass($db, $player) !== null) return null;
		else {
			if (!isset($ips[$ip])) {
				if (is_array($result = ProxyAPI::check($ip, self::options()))) {
					if (isset($result['status']) && isset($result['block'])) {
						if ($result['status'] == 'ok' && $result['block'] == 'yes') {
							return $result;
						}
					}
				}
			} else {
				if (($data = $ips[$ip]) !== null) {
					return ["block_reason" => $data['block_reason']];
				}
			}
			return null;
		}
	}

	public static function options(): array {
		// Input your options for this query including your optional API Key and query flags.
		return array(
			'API_KEY' => GlobalConstants::PROXYCHECK_KEY, // Your API Key.
			'ASN_DATA' => 1, // Enable ASN data response.
			'DAY_RESTRICTOR' => 7, // Restrict checking to proxies seen in the past # of days.
			'VPN_DETECTION' => 1, // Check for both VPN's and Proxies instead of just Proxies.
			'RISK_DATA' => 1, // 0 = Off, 1 = Risk Score (0-100), 2 = Risk Score & Attack History.
			'INF_ENGINE' => 1, // Enable or disable the real-time inference engine.
			'TLS_SECURITY' => 0, // Enable or disable transport security (TLS).
			'QUERY_TAGGING' => 1, // Enable or disable query tagging.
			'CUSTOM_TAG' => '', // Specify a custom query tag instead of the default (Domain+Page).
			'BLOCKED_COUNTRIES' => array(), // Specify an array of countries or isocodes to be blocked.
			'ALLOWED_COUNTRIES' => array() // Specify an array of countries or isocodes to be allowed.
		);
	}

	public function onCompletion(): void {
		if (($closure = $this->fetchLocal("1")) === null) return;
		$closure($this->getResult());
	}

}