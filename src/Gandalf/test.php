<?php

function traceIP(string $ip): ?array {
	$url = "http://api.ipstack.com/$ip?access_key=" ;
	$result = jsonCurl($url);
	$success = !($result["success"] ?? null); // yea this is terrible code gpt didnt even write this i did
	if (!$success) {
		return null;
	}
	$latitude = $result["latitude"] ?? null;
	$longitude = $result["longitude"] ?? null;
	if ($latitude === null || $longitude === null) {
		return null;
	}
	$url2 = "http://api.timezonedb.com/v2.1/get-time-zone?key=" . "&format=json&by=position&lat=$latitude&lng=$longitude";
	$result2 = jsonCurl($url2);
	return !($result2["status"] === "FAILED") ? [$result, $result2] : null;
}

function jsonCurl(string $url): ?array {
	$curl = curl_init($url);
	curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
	$data = curl_exec($curl);
	curl_close($curl);
	return ($data === false) ? null : json_decode($data, true);
}

var_dump(traceIP(""));