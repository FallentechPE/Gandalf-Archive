<?php

namespace Gandalf;


class ProxyAPI
{

	private static array $blocked_orgs = [""];
	private static array $blocked_providers = ["", ""];
	private static array $blocked_providers_in_cities = ["" => [""]];

	public static function check($Visitor_IP, $Options)
	{
		// Set up the correct querying string for the transport security selected.
		if (isset($Options['TLS_SECURITY']) && $Options['TLS_SECURITY']) {
			$URL = "https://";
		} else {
			$URL = "http://";
		}

		// Check if they have enabled blocking or allowing countries and if so, enable ASN checking.
		if (isset($Options['BLOCKED_COUNTRIES']) && !empty($Options['BLOCKED_COUNTRIES'][0])) {
			$Options['ASN_DATA'] = 1;
		} else if (isset($Options['ALLOWED_COUNTRIES']) && !empty($Options['ALLOWED_COUNTRIES'][0])) {
			$Options['ASN_DATA'] = 1;
		}

		// Build up the URL string with the selected flags.
		$URL .= "proxycheck.io/v2/" . $Visitor_IP;
		if (isset($Options['DAY_RESTRICTOR'])) {
			$URL .= "?key=" . $Options['API_KEY'];
		} else {
			$URL .= "?key=";
		}
		if (isset($Options['DAY_RESTRICTOR'])) {
			$URL .= "&days=" . $Options['DAY_RESTRICTOR'];
		}
		if (isset($Options['VPN_DETECTION'])) {
			$URL .= "&vpn=" . $Options['VPN_DETECTION'];
		}
		if (isset($Options['INF_ENGINE'])) {
			$URL .= "&inf=" . $Options['INF_ENGINE'];
		}
		if (isset($Options['ASN_DATA'])) {
			$URL .= "&asn=" . $Options['ASN_DATA'];
		}
		if (isset($Options['RISK_DATA'])) {
			$URL .= "&risk=" . $Options['RISK_DATA'];
		}
		$URL .= "&node=1";
		$URL .= "&port=1";
		$URL .= "&seen=1";

		// By default, the tag used is your querying domain and the webpage being accessed
		// However you can supply your own descriptive tag or disable tagging altogether.
		if (isset($Options['QUERY_TAGGING']) && $Options['QUERY_TAGGING'] && empty($Options['CUSTOM_TAG'])) {
			$Post_Field = "tag=fallentech";
		} else if (isset($Options['QUERY_TAGGING']) && $Options['QUERY_TAGGING'] && !empty($Options['CUSTOM_TAG'])) {
			$Post_Field = "tag=" . $Options['CUSTOM_TAG'];
		} else {
			$Post_Field = "";
		}

		// Performing the API query to proxycheck.io/v2/ using cURL
		$ch = curl_init($URL);

		$curl_options = array(
			CURLOPT_CONNECTTIMEOUT => 30,
			CURLOPT_POST => 1,
			CURLOPT_POSTFIELDS => $Post_Field,
			CURLOPT_RETURNTRANSFER => true
		);

		curl_setopt_array($ch, $curl_options);
		$API_JSON_Result = curl_exec($ch);
		curl_close($ch);

		// Decode the JSON from our API
		$Decoded_JSON = json_decode($API_JSON_Result, true);
		// Output the clear block and block reasons for the IP we're checking.
		if (
			isset($Decoded_JSON[$Visitor_IP]) && (
				in_array($Visitor_IP, $Decoded_JSON) &&
				(isset($Decoded_JSON[$Visitor_IP]["type"]) && in_array($Decoded_JSON[$Visitor_IP]["type"], ["proxy", "VPN"])) ||
				(isset($Decoded_JSON[$Visitor_IP]["risk"]) && $Decoded_JSON[$Visitor_IP]["risk"] > 34) ||
				(isset($Decoded_JSON[$Visitor_IP]["provider"]) && in_array($Decoded_JSON[$Visitor_IP]["provider"], self::$blocked_providers)) ||
				(isset($Decoded_JSON[$Visitor_IP]["organisation"]) && in_array($Decoded_JSON[$Visitor_IP]["organisation"], self::$blocked_orgs)) ||
				(isset($Decoded_JSON[$Visitor_IP]["region"], $Decoded_JSON[$Visitor_IP]["organisation"], self::$blocked_providers_in_cities[$Decoded_JSON[$Visitor_IP]["region"]]) && in_array($Decoded_JSON[$Visitor_IP]["organisation"], self::$blocked_providers_in_cities[$Decoded_JSON[$Visitor_IP]["region"]]))
			)
		) {
			$Decoded_JSON["block"] = "yes";
			$Decoded_JSON["block_reason"] = "vpn";

		} else {

			$Decoded_JSON["block"] = "no";
			$Decoded_JSON["block_reason"] = "na";

		}


		// Country checking for blocking and allowing specific countries by name or isocode.
		if ($Decoded_JSON["block"] == "no" && isset($Options['BLOCKED_COUNTRIES']) && !empty($Options['BLOCKED_COUNTRIES'][0])) {
			if (in_array($Decoded_JSON[$Visitor_IP]["country"], $Options['BLOCKED_COUNTRIES']) or in_array($Decoded_JSON[$Visitor_IP]["isocode"], $Options['BLOCKED_COUNTRIES'])) {
				$Decoded_JSON["block"] = "yes";
				$Decoded_JSON["block_reason"] = "country";
			}
		} else if ($Decoded_JSON["block"] == "yes" && isset($Options['ALLOWED_COUNTRIES']) && !empty($Options['ALLOWED_COUNTRIES'][0])) {
			if (in_array($Decoded_JSON[$Visitor_IP]["country"], $Options['ALLOWED_COUNTRIES']) or in_array($Decoded_JSON[$Visitor_IP]["isocode"], $Options['ALLOWED_COUNTRIES'])) {
				$Decoded_JSON["block"] = "no";
				$Decoded_JSON["block_reason"] = "na";
			}
		}

		return $Decoded_JSON;

	}
}