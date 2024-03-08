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
	const URL_MIDDLEWARE = "http://dev-kueski.lievant.com.mx/api/";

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
	 * KueskiLib constructor.
	 * @param string $apiKey
	 * @param string $kpVersion
	 * @param string $kpSource
	 * @param bool $sandbox
	 * @param string $kpName
	 * @param string $kpTrigger
	 */
	public function __construct(
		$apiKey,
		$kpVersion,
		$kpSource,
		$sandbox = false,
		$kpName = 'kueski_woocommerce',
		$kpTrigger = 'checkout_button'
	)
	{
		$this->apiKey = $apiKey;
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
	 * @return bool
	 */
	public function isSandbox()
	{
		return $this->sandbox;
	}

	public function conexionMiddleware() {
		$url = $_SERVER["HTTP_HOST"];
		$ch = curl_init();

		curl_setopt($ch, CURLOPT_URL, self::URL_MIDDLEWARE . "validate-merchant?public_key={$this->apiKey}");
		curl_setopt($ch, CURLOPT_HEADER, 0);
		curl_setopt($ch, CURLOPT_AUTOREFERER, false);
  		curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
  		curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
		curl_setopt($ch, CURLOPT_REFERER, $url);

		$result = curl_exec($ch);
		curl_close($ch);

		if (!$result) {
			return false;
		}
		
		return $result;
	}

	public function isApiKeyValid() {
		$url = $_SERVER["HTTP_HOST"];
		$ch = curl_init();

		curl_setopt($ch, CURLOPT_URL, self::URL_MIDDLEWARE . "validate-key?api_key={$this->apiKey}&sandbox={$this->sandbox}");
		curl_setopt($ch, CURLOPT_AUTOREFERER, false);
  		curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
  		curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
		curl_setopt($ch, CURLOPT_REFERER, $url);
		$result = curl_exec($ch);
		curl_close($ch);

		if (!$result) {
			return false;
		}

		return json_decode($result, true);
	}
}