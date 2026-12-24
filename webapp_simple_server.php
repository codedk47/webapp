<?php
// Copyright 2011 ZERONETA
// SPDX-License-Identifier: Apache-2.0
declare(strict_types=1);
use Io\Poll\{Context, Event};
class webapp_simple_server_udp
{
	//function __construct()
	static function bind(string $address, Closure $receive):void
	{
		//UDP Server
		new class(static::class, $address, $receive)
		{

		};
		$socket = stream_socket_server($address, $errno, $errstr, STREAM_SERVER_BIND);

		$data = @stream_socket_recvfrom($this->socket, 1500, 0, $remote);
	}
}
class webapp_simple_server_tcp implements Stringable, Countable
{
	const maxlen = 8192;
	private string $proto = '';
	public readonly StreamPollHandle $handle;
	function __construct(private readonly mixed $stream)
	{
		stream_set_read_buffer($stream, 0);
		$this->handle = new StreamPollHandle($stream);
	}
	function __destruct()
	{
		fclose($this->stream);
	}
	function __toString():string
	{
		return $this->proto;
	}
	function count():int
	{
		return strlen($this->proto);
	}
	function __invoke():bool
	{
		if (is_string($data = stream_get_contents($this->stream)) && strlen($data))
		{
			$this->proto .= $data;
			return strlen($this->proto) < static::maxlen;
		}
		return FALSE;
	}



	// function peek(&$data, int $length):bool
	// {
	// 	return is_string($data = stream_socket_recvfrom($this->stream, $length, STREAM_PEEK));
	// }
	// function read(&$data, int $length):bool
	// {
	// 	return is_string($data = fread($this->stream, $length)) && strlen($data) === $length;
	// }
	function seek(&$data, string $needle):bool
	{
		if ($offset = strpos($this->proto, $needle))
		{
			$data = substr($this->proto, 0, $offset += strlen($needle));
			$this->proto = substr($this->proto,  $offset);
			return TRUE;
		}
		return FALSE;
	}
	function line(&$data):bool
	{
		return $this->seek($data, "\n");
	}




	function readable(&$data, &$packed):bool
	{
		return $packed = $this->line($data);
	}
	function send(string $data):bool
	{
		return fwrite($this->stream, $data) === strlen($data);
	}

	static function listen(string $address, Closure $readable):void
	{
		//TCP Server
		new class(static::class, $address, $readable)
		{
			private readonly WeakMap $heap;
			private readonly Context $poll;
			function __construct(public readonly string $buffer, string $address, Closure $readable)
			{
				$this->heap = new WeakMap;
				$server = stream_socket_server($address, $errno, $errstr, STREAM_SERVER_BIND | STREAM_SERVER_LISTEN);
				$poll = new Context;
				$poll->add(new StreamPollHandle($server), [Event::Read]);
				while (TRUE) foreach ($poll->wait() as $watcher)
				{
					$handle = $watcher->getHandle();
					if ($handle->getStream() === $server)
					{
						if (stream_set_blocking($stream = stream_socket_accept($server), FALSE))
						{
							$buffer = new $this->buffer($stream);
							$poll->add($buffer->handle, [Event::Read]);
							$this->heap[$buffer->handle] = $buffer;
						}
						continue;
					}
					$buffer = $this->heap[$handle];
					while ($buffer->readable($data, $packed))
					{
						if ($packed && $readable->call($buffer, $data, $this))
						{
							break;
						}
						continue 2;
					}
					unset($this->heap[$handle]);
					$watcher->remove();
				}
			}

		};
	}

}

class webapp_simple_server_http extends webapp_simple_server_tcp
{
	const status = [
		// 1xx 信息响应 (Informational)
		100 => 'Continue',
		101 => 'Switching Protocols', // WebSocket 握手升级必需

		// 2xx 成功响应 (Success)
		200 => 'OK',
		201 => 'Created',
		202 => 'Accepted',
		204 => 'No Content',          // 无响应体（注意：204 禁止发送 Content-Length 和 Body）
		206 => 'Partial Content',     // 视频/大文件断点续传（Range 请求）

		// 3xx 重定向 (Redirection)
		301 => 'Moved Permanently',
		302 => 'Found',
		303 => 'See Other',
		304 => 'Not Modified',        // 协商缓存命中（注意：304 禁止发送 Body）
		307 => 'Temporary Redirect',
		308 => 'Permanent Redirect',

		// 4xx 客户端错误 (Client Error)
		400 => 'Bad Request',
		401 => 'Unauthorized',
		403 => 'Forbidden',
		404 => 'Not Found',
		405 => 'Method Not Allowed',
		408 => 'Request Timeout',
		411 => 'Length Required',
		413 => 'Content Too Large',   // 请求体超过 Max Body Size 限制
		414 => 'URI Too Long',
		415 => 'Unsupported Media Type',
		416 => 'Range Not Satisfiable',
		422 => 'Unprocessable Content',
		426 => 'Upgrade Required',
		429 => 'Too Many Requests',
		431 => 'Request Header Fields Too Large', // 请求头超过 8KB/16KB 限制

		// 5xx 服务端错误 (Server Error)
		500 => 'Internal Server Error',
		501 => 'Not Implemented',
		502 => 'Bad Gateway',
		503 => 'Service Unavailable',
		504 => 'Gateway Timeout',
		505 => 'HTTP Version Not Supported',
	];
	
	private array $request;
	private int $offset = -1;
	private string $method, $path, $version;
	function request_header(string $name, ?string $default = NULL):?string
	{
		return $this->request[strtoupper($name)] ?? $default;
	}

	function readable(&$data, &$packed):bool
	{
		do
		{
			if (empty($this->request))
			{
				if ($this() === FALSE)
				{
					break;
				}
				if ($this->seek($header, "\r\n\r\n"))
				{
					$pos = strpos($header, "\r\n");
					if (count($request = explode(' ', substr($header, 0, $pos), 3)) !== 3)
					{
						break;
					}
					[$this->method, $this->path, $this->version, $this->request] = [...$request,
						preg_match_all('/([\w\-]+)\:\s*([^\r\n]+)/', substr($header, $pos), $matches, PREG_PATTERN_ORDER) === FALSE
							? [] : array_combine(array_map(strtoupper(...), $matches[1]), $matches[2])];
				}
			}
			if ($this->request)
			{
				$packed = TRUE;
				print_r($this->request);
			}
			return TRUE;
			
			// var_dump(2);
			// if ($this->offset === -1)
			// {
			// 	var_dump(3);
			// 	$this->offset = $this->pos("\r\n\r\n");

			// 	var_dump($this->offset);

			// 	$packed = TRUE;
			// 	if ($this->offset !== -1)
			// 	{


			// 		// if ($this->peek($header, $this->offset) === FALSE)
			// 		// {
			// 		// 	break;
			// 		// }
			// 		// $pos = strpos($header, "\r\n");
			// 		// if (count($request = explode(' ', substr($header, 0, $pos), 3)) !== 3)
			// 		// {
			// 		// 	break;
			// 		// }


					// [$this->requests['method'], $this->requests['path'], $this->requests['version'], $this->requests['headers']] = [...$request,
					// 	preg_match_all('/([\w\-]+)\:\s*([^\r\n]+)/', substr($header, $pos), $matches, PREG_PATTERN_ORDER) === FALSE
					// 		? [] : array_combine(array_map(strtoupper(...), $matches[1]), $matches[2])
					// ];
					// if ($this->request_content_length())
					// {
					// 	//暂不处理提交数据
					// 	break;
					// }
			// 	}
			// }
			// return $this->offset !== -1
			// 	&& $this->count() >= ($length = $this->offset + $this->request_content_length())
			// 	? $this->readrequest() && $this->cut($length) && ($this->offset = -1) : TRUE;
			return TRUE;
		} while (0);
		return FALSE;
	}


	function response(string $data, array $headers = [], int $status = 200):bool
	{

		// HTTP/1.1 200 OK
		// print_r($headers + [
		// 	'date' => gmdate('D, d M Y H:i:s \G\M\T'),
		// 	'server' => 'webapp',
		// 	'connection' => 'close',
		// 	'content-length' => strlen($data)
		// ] );
		

		$this->send(join("\r\n", [
			'HTTP/1.1 200 OK',
			'Date: ' . gmdate('D, d M Y H:i:s \G\M\T'),
			'Server: webapp',
			'Connection: close',
			'Content-Length: ' . strlen($data),
			'Content-Type: text/html; charset=UTF-8',
			"\r\n",
			$data,
			''
		]));


		return FALSE;
	}
}
class webapp_simple_server_websocket extends webapp_simple_server_http
{
	
}
webapp_simple_server_http::listen('tcp://127.0.0.1:8014', function($data, $ctx)
{
	var_dump($this->path);
	return TRUE;

	
	
	// echo $buffer->read(8124);
	// print_r($ctx);


	//return $this->response('<h1>hi webapp!</h1>', ['Server' => 'dwdwd']);
});

