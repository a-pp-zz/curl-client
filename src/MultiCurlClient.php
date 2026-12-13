<?php
/**
 * Simple MultiCurl Client
 * @package Http
 * @version	3.0.1
 */
namespace AppZz\Http;
use \AppZz\Helpers\Arr;
use \AppZz\Http\CurlClient\Exceptions\MultiCurlClientException;

class MultiCurlClient {

	private $_mc;
	private $_results;
	private $_queue;

	public function __construct ()
	{
		$this->_mc = curl_multi_init ();
		$this->_queue = [];
		$this->_results = [];
	}

	public static function factory ()
	{
		return new MultiCurlClient ();
	}

	public function add ($request, $params = [])
	{
		if (is_array ($request) AND ! empty ($request)) {
			foreach ($request as $r) {
				$this->add ($r, $params);
			}
			return $this;
		} elseif ($request instanceof CurlClient) {
			$request = $request->get_request();
		} elseif (is_string ($request)) {
			$request = CurlClient::get ($request, $params)->get_request();
		} elseif ( ! is_resource ($request) or ! $request instanceof \CurlHandle) {
			throw new MultiCurlClientException ('Wrong type of request');
		}

		curl_multi_add_handle ($this->_mc, $request);
		$request_id = $this->_get_request_id ($request);
		$this->_queue[] = $request_id;

		return $this;
	}

	public function execute ()
	{
		do {
		  	$status = curl_multi_exec ($this->_mc, $running);

	        if ($status !== CURLM_OK) {
	            throw new RuntimeException(curl_multi_strerror($status));
	        }

		  	curl_multi_select ($this->_mc, 1.0);
		} while ($running > 0);

	    while (($info = curl_multi_info_read ($this->_mc)) !== false) {
	    	$this->_add_result ($info['handle']);
	    }

	    return $this;
	}

	public function get_results ()
	{
		if ($this->_mc) {
			curl_multi_close ($this->_mc);
		}

		ksort ($this->_results);
		return $this->_results;
	}

	private function _get_request_id (mixed $handle)
	{
		if (is_resource($handle)) {
			$request_id = (string)$handle;
		} elseif ($handle instanceof \CurlHandle) {
			$request_id = spl_object_id ($handle);
		}

		return $request_id;
	}

	public function _add_result ($handle)
	{
		if (is_resource($handle) or $handle instanceof \CurlHandle) {

			$request_id = $this->_get_request_id ($handle);
			$result = CurlClient\Response::factory ($handle, TRUE)
											->verbose (FALSE)
											->execute();

			$qid = Arr::get (array_flip ($this->_queue), $request_id, 0);
			$this->_results[$qid] = $result;

			curl_multi_remove_handle ($this->_mc, $handle);

			if (version_compare(PHP_VERSION, '8.5.0', '<')) {
				curl_close ($handle);
			}
		} else {
			throw new MultiCurlClientException ('Wrong curl handle');
		}

		return $this;
	}
}
