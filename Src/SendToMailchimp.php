<?php

namespace BasicForm\Src;

use BasicForm\Admin\FormConfig;

class SendToMailchimp
{

	private string $access_token = '';
	private string $list_id = '';
	private string $base = 'https://us3.api.mailchimp.com/3.0/';
	public int $res = 0;


	public function __construct($data)
	{
		if(!isset($data['email'])) return;
		if (FormConfig::sync_to_mailchimp() && FormConfig::is_ready()) {
			$this->list_id = FormConfig::mailchimp_list();
			$this->access_token = FormConfig::mailchimp_secret();
		} else {
			return;
		}
		$this->send_to_mailchimp($data);
		if($this->res === 0) {
			error_log('Mailchimp: ' . $data['email'] . ' not added. An unknown error occurred');
		}
	}

	//API interrogator
	private function callAPI($method, $endpoint, $data){
		$url = $this->base . $endpoint;

		$curl = curl_init();
		switch ($method){
			case "POST":
				curl_setopt($curl, CURLOPT_POST, 1);
				if ($data)
					curl_setopt($curl, CURLOPT_POSTFIELDS, $data);
				break;
			case "PUT":
				curl_setopt($curl, CURLOPT_CUSTOMREQUEST, "PUT");
				if ($data)
					curl_setopt($curl, CURLOPT_POSTFIELDS, $data);
				break;
			default:
				if ($data)
					$url = sprintf("%s?%s", $url, http_build_query($data));
		}
		// OPTIONS:
		curl_setopt($curl, CURLOPT_URL, $url);
		curl_setopt($curl, CURLOPT_HTTPHEADER, array(
			"Authorization: Basic " . $this->access_token,
			"Content-Type: application/json",
			"cache-control: no-cache"
		));
		curl_setopt($curl, CURLOPT_RETURNTRANSFER, 1);
		curl_setopt($curl, CURLOPT_HTTPAUTH, CURLAUTH_BASIC);
		// EXECUTE:
		$result = curl_exec($curl);
		if(!$result){die("1");}
		curl_close($curl);
		return $result;
	}


	//Prep for API call to MC. Expects a data array with "email" field included.
	private function send_to_mailchimp( array $data ): void
	{
		$list_id = $this->list_id;
		$method = "PUT";
		$endpoint = 'lists/' . $list_id . '/members/' . md5(strtolower($data['email']));
		$response = $this->callAPI($method, $endpoint, json_encode($data));
		$response = json_decode($response);
		if(isset($response->id)) {
			$this->res = 1;
		}
	}

}

