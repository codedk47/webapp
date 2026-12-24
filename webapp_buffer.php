<?php
// Copyright 2011 ZERONETA
// SPDX-License-Identifier: Apache-2.0
declare(strict_types=1);
class webapp_buffer
{

	// function __construct(private $stream)
	// {

	// }
	const maxlen = 8192;
	private string $data = '';
	function clear():static
	{
		$this->data = '';
		return $this;
	}
	function input($stream):bool
	{
		if (is_string($data = stream_get_contents($stream)) && strlen($data))
		{
			$this->data .= $data;
			return strlen($this->data) < static::maxlen;
		}
		return FALSE;
	}


	
	function readable():bool
	{
		return TRUE;
	}
}
class webapp_buffer_http_request extends webapp_buffer
{
	private array $request;


	// function readable($stream)
	// {




	// }


	static function from_stream($stream)
	{

	}
}