<?php
declare(strict_types=1);
/*
1.登录 Telegram 并转到 https://telegram.me/botfather
2.点击网页界面中的 Start 按钮或输入 /start
3.点击或输入 /newbot 并输入名称
4.为聊天机器人输入一个用户名，该名称应以“bot”结尾（例如 garthsweatherbot）
5.复制生成的访问令牌
https://api.telegram.org/bot{token}/{method}
https://core.telegram.org/bots/api#available-methods
*/
class webapp_client_telegram_message extends ArrayObject implements Stringable
{
	//public private(set) ?int $update_id, $message_id, $from_id, $chat_id;
	public private(set) int $chat_id;
	public private(set) ?string $event;
	public private(set) bool $private = TRUE;
	public private(set) array $entities = [];
	function __construct(public readonly array $data = [])
	{
		if (isset($data['update_id']))
		{
			next($data);
			$this->chat_id = match ($this->event = key($data))
			{
				'message' => isset($data['message']['chat']['id']) && is_int($data['message']['chat']['id']) ? $data['message']['chat']['id'] : 0,
				default => 0
			};
			//$this->update_id = $data['update_id'];

			
			// if (method_exists($this, ))
			// {
			// 	call_user_func([$this, "handle_{$method}"], $data)
			// 	$this->"handle_{$method}"($data);
			// }

			

			// // match (TRUE)
			// // {
			// // 	isset($data['message']) => ,
			// // 	 => ,
			// // }

			// // //, $data['message']['message_id'], $data['message']['from']['id'], $data['message']['chat']['id']


			// // // [$this->update_id, $this->message_id, $this->from_id, $this->chat_id, $this->private, $this->entities] = [
			// // // 	$data['update_id'], $data['message']['message_id'], $data['message']['from']['id'], $data['message']['chat']['id'],
			// // // 	($data['message']['chat']['type'] ?? NULL) === 'private',
			// // // 	$data['message']['entities'] ?? []
			// // // ];
			//parent::__construct(['event' => $this->event]);
		}
		else
		{
			$this->chat_id = $data['chat_id'] ?? 0;
		}
		parent::__construct(['chat_id' => $this->chat_id]);
		// else
		// {
		// 	parent::__construct(['chat_id' => $this->chat_id = $data]);
		// }
		



		// if ($message === NULL)
		// {
		// 	$message = $webapp->request_content();
		// 	$this->update_id = $message['update_id'];
		// 	parent::__construct($message['message'], ArrayObject::STD_PROP_LIST);
		// }
		// else
		// {
		// 	$this->update_id = 0;
		// 	parent::__construct($message, ArrayObject::STD_PROP_LIST);
		// }
		// //$this['chat']['id'], $this['from']['id']
		// $callbacks = [];
		// if (isset($this['entities']))
		// {
		// 	foreach ($this['entities'] as $entitie)
		// 	{
		// 		if ($entitie['type'] === 'bot_command'
		// 			&& method_exists($this, $command = 'cmd_' . $this->text($entitie['offset'] + 1, $entitie['length'] - 1))) {
		// 			$extend = $this->text($entitie['offset'] + $entitie['length']);
		// 			$callbacks[$command] = $extend ? explode(' ', $extend) : [];
		// 		}
		// 	}
		// }
		// try
		// {
		// 	if ($this(count($callbacks)))
		// 	{
		// 		foreach ($callbacks as $method => $params)
		// 		{
		// 			if (count($params) >= (new ReflectionMethod($this, $method))->getNumberOfRequiredParameters())
		// 			{
		// 				$this->{$method}(...$params);
		// 			}
		// 			else
		// 			{
		// 				$this->reply_message('The command parameter is not enough');
		// 			}
		// 		}
		// 	}
		// }
		// catch (Error $error)
		// {
		// 	$this->reply_message((string)$error);
		// }
	}
	function is_private():bool
	{
		
	}
	function entities(string $type):array
	{
		$all = [];
		foreach ($this->entities as $entities)
		{
			if ($entities['type'] === $type)
			{
				$all[] = substr($data['message']['text'], $entities['offset'], $entities['length']);
			}
		}
		return $all;
	}
	function mention(string $name):bool
	{
		return in_array($name, $this->entities('mention'), TRUE);
	}

	// function text(int $offset = 0, int $length = NULL):string
	// {
	// 	return substr($this['text'], $offset, $length);
	// }
	// function send_message(int|string $chat_id, string $text):bool
	// {
	// 	return array_key_exists('message_id', $this->webapp->telegram->send_message($chat_id, $text));
	// }
	// function __invoke(int $hits):bool
	// {
	// 	return $hits > 0 || $this->reply_message((string)$this);
	// }
	function  __invoke():static
	{

	}
	function __toString():string
	{
		return json_encode($this->getArrayCopy(), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
	}
	function dumpdata(string $filename):bool
	{
		return file_put_contents($filename, json_encode($this->data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)) !== FALSE;
	}
	function response()
	{
		
	}
	function text(string $message):static
	{
		$this['text'] = $message;
		return $this;
	}
	function markup(array $contents, string $type = 'inline_keyboard'):static
	{
		$this['reply_markup'][$type] = $contents;
		return $this;
	}
	function reply():string
	{
		return json_encode([
			'method' => 'sendMessage',
			'chat_id' => $this->chat_id,
			'text' => "收到消息：{$this['message']['text']}",
			'reply_to_message_id' => $this->message_id,
		], JSON_UNESCAPED_UNICODE);
	}
	function reply_markup():string
	{
		return json_encode([
			'method' => 'sendMessage',
			'chat_id' => $this->chat_id,
			'text' => '请选择操作：',
			'reply_markup' => [
				// 二维数组：外层代表“行”，内层代表同一行里的“列”
				'inline_keyboard' => [
					// 第一行：两个按钮并排
					[
						['text' => '✅ 确认执行', 'callback_data' => 'action_confirm'],
						['text' => '❌ 取消操作', 'callback_data' => 'action_cancel'],
					],
					// 第二行：一个独占整行的网页跳转按钮
					[
						['text' => '🌐 访问官网', 'url' => 'https://telegram.org'],
					],
					// 第三行：复制到剪贴板按钮（Bot API 7.11+ 支持）
					[
						['text' => '📋 复制邀请码', 'copy_text' => ['text' => 'VIP888']],
					],
				],
			],
			'reply_to_message_id' => $this->message_id,
		], JSON_UNESCAPED_UNICODE);
	}
	// function reply_message(string $text, bool $private = FALSE):bool
	// {
	// 	return $this->send_message($this[$private ? 'from' : 'chat']['id'], $text);
	// }
	// function cmd_start()
	// {
	// 	$commands = ['Supported commands:'];
	// 	foreach (get_class_methods($this) as $command)
	// 	{
	// 		if (str_starts_with($command, 'cmd_'))
	// 		{
	// 			$commands[] = '/' . substr($command, 4);
	// 		}
	// 	}
	// 	$this->reply_message(join("\n", $commands));
	// }
	// function cmd_version()
	// {
	// 	$this->reply_message($this->webapp['copy_webapp']);
	// }
	static function from(string|array|webapp $message):static
	{
		return new static(is_array($data = match (TRUE)
		{
			$message instanceof webapp => $message->request_content(),
			is_string($message) && json_validate($message) => json_decode($message, TRUE),
			default => is_array($message) ? $message : NULL
		}) ? $data : []);
	}
	static function to(int $chat_id):static
	{

	}
}
class webapp_client_telegram_bot extends webapp_client_http
{
	//public private(set) array $response;
	function __construct(string $token)
	{
		parent::__construct("https://api.telegram.org/bot{$token}/");
		//$this->debug();
	}
	function api(string $method, &$result, ?array $data = NULL):bool
	{
		if ($this->request($data === NULL ? 'GET' : 'POST', "{$this->url}{$method}", $data, 'application/json')
			&& is_array($content = $this->content())
			&& isset($content['ok'], $content['result'])
			&& $content['ok']) {
			$result = $content['result'];
			return TRUE;
		}
		return FALSE;
		// $this->request("{$this->url}{$method}", $data ? ['method' => 'POST', 'data' => $data] : []);
		// return $this->status($this->response) === 200
		// 	&& is_array($content = $this->content())
		// 	&& ($content['ok'] ?? FALSE) ? $content['result'] : FALSE;
	}
	#https://core.telegram.org/bots/api#getupdates
	function get_updates(int $offset = -1):array
	{
		return $this->api('getUpdates', $result, ['offset' => $offset]) ? $result : [];
	}
	#https://core.telegram.org/bots/api#setwebhook
	function set_webhook(?string $url = NULL):bool
	{
		$a = $this->api('setWebhook', $result, is_string($url) ? ['url' => $url] : NULL);
		var_dump($a, $result);
		return boolval($a);
	}
	#https://core.telegram.org/bots/api#getwebhookinfo
	function get_webhook_info():array
	{
		return $this->api('getWebhookInfo',  $result) ? $result : [];
	}
	function delete_message(int|string $chat_id, int $message_id):bool
	{
		return $this->api('deleteMessage', ['chat_id' => $chat_id, 'message_id' => $message_id]);
	}
	#https://core.telegram.org/bots/api
	function get_me():array
	{
		return $this->api('getMe');
	}
	#https://core.telegram.org/bots/api#sendmessage
	// function send_message(int|string $chat_id, string $text):array
	// {
	// 	return $this->api('sendMessage', ['chat_id' => $chat_id, 'text' => $text]);
	// }
	function new_message(int $chat_id):webapp_client_telegram_message
	{
		return new webapp_client_telegram_message($chat_id);
	}
	function send_message(webapp_client_telegram_message $message):bool
	{
		print_r( $message->getArrayCopy());

		return $this->api('sendMessage', $result, $message->getArrayCopy());
	}
	static function token(string $token):static
	{
		return new static($token);
	}
}