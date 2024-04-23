<?php
/**
* Module Kueski
*
* @author	Lievant
* @copyright 2020 Lievant
* @license   Commercial use allowed (Non-assignable & non-transferable),
*            can modify source-code but cannot distribute modifications
*            (derivative works).
*/

include_once(dirname(__FILE__).'/vendor/autoload.php');

use Jwt\Jwt;
use Jwt\Algorithm\HS256Algorithm;
use Jwt\Exception\ExpiredException;

class KueskiLib
{
	const URL_PRODUCTION = "https://api.kueskipay.com/";
	const URL_SANDBOX = "https://testing.kueskipay.com/";

	/**
	 * @var bool
	 */
	private $sandbox;
	
	/**
	 * @var string
	 */
	private $apiKey;
	/**
	 * @var string
	 */
	private $kpName;

	/**
	 * @var string
	 */
	private $kpVersion;

	/**
	 * @var string
	 */
	private $kpTrigger;

	/**
	 * @var string
	 */
	private $kpSource;
	
	/**
	 * @var string
	 */
	private $apiSecret;

	/**
	 * KueskiLib constructor.
	 * @param string $apiKey
	 * @param $kpName
	 * @param $kpVersion
	 * @param $kpTrigger
	 * @param $kpSource
	 * @param bool $sandbox
	 */
	public function __construct(
		$apiKey,
		$apiSecret,
		$kpName,
		$kpVersion,
		$kpTrigger,
		$kpSource,
		$sandbox = false
	)
	{
		$this->apiKey = $apiKey;
		$this->apiSecret = $apiSecret;
		$this->sandbox = $sandbox;
		$this->kpName = $kpName;
		$this->kpVersion = $kpVersion;
		$this->kpTrigger = $kpTrigger;
		$this->kpSource = $kpSource;
	}

	/**
	 * @return string
	 */
	public function getApiKey()
	{
		return $this->apiKey;
	}
	
	/**
	 * @return string
	 */
	public function getApiSecret()
	{
		return $this->apiSecret;
	}

	/**
	 * @return bool
	 */
	public function isSandbox()
	{
		return $this->sandbox;
	}

	/**
	 * @return string
	 */
	public function getUrl() {
		if ($this->isSandbox()) {
			return self::URL_SANDBOX;
		} else {
			return self::URL_PRODUCTION;
		}
	}

	public function isApiKeyValid() {
		$ch = curl_init();

		$url = $this->getUrl() . "v1/validate-keys?api_key=" . $this->getApiKey();

		curl_setopt($ch, CURLOPT_URL, $url);
		curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
		curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 0);
		curl_setopt($ch, CURLOPT_TIMEOUT, 0);
		$result = curl_exec($ch);
		curl_close($ch);

		if (!$result) {
			return false;
		}

		return json_decode($result, true);
	}
	public function createOrder($arr_order) {
		$ch = curl_init();

		$post = json_encode($arr_order);
		$header = array();

		$header[] = "Authorization: Bearer " . $this->getApiKey();
		$header[] = 'Content-Length: ' . strlen($post);
		$header[] = 'Content-Type: application/json';
		$header[] = 'kp-name: ' . $this->kpName;
		$header[] = 'kp-version: ' . $this->kpVersion;
		$header[] = 'kp-source: ' . $this->kpSource;
		$header[] = 'kp-trigger: ' . $this->kpTrigger;
		curl_setopt($ch, CURLOPT_URL, $this->getUrl() . "v1/payments");
		curl_setopt($ch, CURLOPT_HTTPHEADER, $header);
		curl_setopt($ch, CURLOPT_CUSTOMREQUEST, "POST");
		curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
		curl_setopt($ch, CURLOPT_POSTFIELDS, $post);
		
		WC_Kueski_Gateway::debug("createOrder RAW[".$this->getUrl() . "v1/payments]:\n\n".implode("\n", $header)."\n\n$post\n\n");
		$result = curl_exec($ch);
		curl_close($ch);
		WC_Kueski_Gateway::debug("createOrder RAW RESPONSE:\n\n".$result);
		if (!$result) {
			return false;
		}
		$result = json_decode($result);
		
		if ($result->status == "fail" || $result->status == "error") {
			throw new \Exception($result->message);
		}
		return array('url' => $result->data->callback_url, 'data' => $result->data);
	}
	public function decodeJWT($data) {
		try {
			return array(
				'error' => false,
				'data' => Jwt::decode($data, ['algorithm' => new HS256Algorithm($this->getApiSecret())])->getPayload()
			);
		} catch (Exception $e) {
			return array(
				'error' => true,
				'data' => false,
				'error_str' => 'Error Nro '.$e->getCode().' -> '.$e->getMessage().' ['.$e->getfile().':'.$e->getLine().']'
			);
		}
	}
	public function encodeJWT($data) {
		return Jwt::encode($data, new HS256Algorithm($this->getApiSecret()));
	}
	public function confirmWebhook($data, $jwt_token = false) {
		$data['iat'] = time();
		$data['exp'] = time() + 24 * 3600;
		$data['jti'] = hash('sha256', $this->getApiSecret().':'.$data['iat']);
		$data['public_key'] = $this->getApiKey();

		$post = json_encode($data);
		$header = array();
		$jwt = $this->encodeJWT($data);
		header_remove();

		if ($jwt_token === $this->getApiSecret()) {
			$jwt = $this->getApiSecret();
		}

		header("Authorization: Bearer " . $jwt);
		header('Content-Type: application/json');
		header('kp-name: ' . $this->kpName);
		header('kp-version: ' . $this->kpVersion);
		header('kp-source: ' . $this->kpSource);
		header('kp-trigger: ' . $this->kpTrigger);

		echo $post;
		
		WC_Kueski_Gateway::debug("confirmWebhook: '$post' Token: $jwt");

		exit;
	}
}