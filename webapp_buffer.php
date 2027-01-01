<?php
// Copyright 2011 ZERONETA
// SPDX-License-Identifier: Apache-2.0
declare(strict_types=1);
use Io\Poll\{Context, Event};
use Time\Duration;
class webapp_buffer_tcp
{
	const maxlen = 8192;
	private string $data = '';
	public private(set) StreamPollHandle $handle;
	function __construct(protected private(set) mixed $stream)
	{
		stream_set_read_buffer($stream, 0);
		$this->handle = new StreamPollHandle($stream);
	}

	function clear():static
	{
		$this->data = '';
		return $this;
	}
	function name(bool $local = FALSE):string
	{
		return stream_socket_get_name($this->stream, !$local);
	}
	function send(string $data):bool
	{
		return fwrite($this->stream, $data) === strlen($data);
	}
	function recv(&$data = NULL):bool
	{
		if (is_string($data = stream_get_contents($this->stream)) && strlen($data))
		{
			$this->data .= $data;
			return strlen($this->data) < static::maxlen;
		}
		return FALSE;
	}
	function seek(&$data, string $needle):bool
	{
		if ($offset = strpos($this->data, $needle))
		{
			$data = substr($this->data, 0, $offset += strlen($needle));
			$this->data = substr($this->data, $offset);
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
		return $packed = $this->recv($data);
	}



	static function listen(string $address, Closure $readable, array $context = []):void
	{
		//TCP Server
		new class(static::class, $address, $readable, $context) implements ArrayAccess, Countable, IteratorAggregate
		{
			public $test;
			private readonly WeakMap $heap;
			private readonly Context $poll;
			function __construct(public readonly string $buffer, string $address, Closure $readable, array $context)
			{
				$this->heap = new WeakMap;
				$server = stream_socket_server($address, $errno, $errstr, STREAM_SERVER_BIND | STREAM_SERVER_LISTEN, stream_context_create($context));
				$poll = new Context;
				$poll->add(new StreamPollHandle($server), [Event::Read]);
				while (TRUE)
				{
					
					foreach ($poll->wait(Duration::fromSeconds(1)) as $watcher)
					{
						$handle = $watcher->getHandle();
						if ($handle->getStream() === $server)
						{
							if (stream_set_blocking($stream = stream_socket_accept($server), FALSE) && stream_set_timeout($stream, 4))
							{
								// && stream_set_timeout($stream, 4)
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
					if ($this->test)
					{
						var_dump($this->heap->count());
					}
					else{
						$this->test = stream_socket_client('tcp://127.0.0.1:8014');
						var_dump($this->test);
					}
				}

			}
			function count():int
			{
				return $this->heap->count();
			}
		};
	}
}
class webapp_buffer_http extends webapp_buffer_tcp
{
	private ?array $headers = NULL;
	public private(set) string $version = 'HTTP/1.1', $method, $path, $host;
	public private(set) int $length = 0;
	function __destruct()
	{
		echo "-------------------------------close------------------------------------",$this->name(),"\n";
	}
	function readable(&$data, &$packed):bool
	{
		do
		{
			if ($this->headers === NULL)
			{
				if ($this->recv() === FALSE)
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
					[$this->method, $this->path, $this->version, $this->headers] = [...$request,
						preg_match_all('/([\w\-]+)\:\s*([^\r\n]+)/', substr($header, $pos), $matches, PREG_PATTERN_ORDER) === FALSE
							? [] : array_combine(array_map(strtoupper(...), $matches[1]), $matches[2])];
					$this->length = $this->request_header('content-length') ?? 0;
					if ($this->length > static::maxlen)
					{
						break;
					}
					$this->host = $this->request_header('host') ?? strrchr($this->name(), ':', TRUE);
					$this->method = strtoupper($this->method);
				}
			}
			if (is_array($this->headers))
			{
				printf("%s %s %s\n", $this->method, $this->path, $this->version);



				// if 

				$packed = TRUE;


				// $data = $this->path;
				// print_r($this->headers);
				// var_dump($this->method, $this->path, $this->version);
			}
			return TRUE;

		} while (0);
		return FALSE;
	}
	function request_header(string $name, ?string $default = NULL):?string
	{
		return $this->headers[strtoupper($name)] ?? $default;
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
		

		return $this->send(join("\r\n", [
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


	}
}
webapp_buffer_http::listen('tcp://0.0.0.0:8014', function($data, $ctx)
{
	var_dump($this->host);
	//var_dump($data, $ctx);


	return $this->response('hello webapp!');
});