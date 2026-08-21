<?php

require_once __DIR__ . '/config/session.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config.php';

if (php_sapi_name() !== 'cli') {
    die("Run from command line: php websocket_server.php\n");
}

$host = $config['websocket_host'] ?? '0.0.0.0';
$port = $config['websocket_port'] ?? 8080;
$address = 'tcp://' . $host . ':' . $port;

$server = stream_socket_server($address, $errno, $errstr);
if (!$server) die("Could not create socket: $errstr ($errno)\n");

$clients = [];
echo "WebSocket server started on port 8080\n";

function sendNotification($message) {
    echo "Broadcasting: $message\n";
}

while (true) {
    $read = [$server];
    foreach ($clients as $client) {
        $read[] = $client;
    }
    
    $write = $except = null;
    stream_select($read, $write, $except, null);
    
    if (in_array($server, $read)) {
        $client = stream_socket_accept($server, -1);
        if ($client) {
            $headers = '';
            while (($line = stream_get_line($client, 1024, "\r\n")) !== false) {
                if (trim($line) === '') break;
                $headers .= $line;
                if (strpos($line, 'Sec-WebSocket-Key:') !== false) {
                    preg_match('/Sec-WebSocket-Key: (.*)/', $line, $matches);
                    $key = trim($matches[1]);
                    $accept = base64_encode(sha1($key . '258EAFA5-E914-47DA-95CA-C5AB0DC85B11', true));
                    fwrite($client, "HTTP/1.1 101 Switching Protocols\r\n");
                    fwrite($client, "Upgrade: websocket\r\n");
                    fwrite($client, "Connection: Upgrade\r\n");
                    fwrite($client, "Sec-WebSocket-Accept: $accept\r\n\r\n");
                    $clients[] = $client;
                    break;
                }
            }
        }
    }
    
    foreach ($clients as $i => $client) {
        if (!in_array($client, $read)) continue;
        
        $data = @stream_get_line($client, 1024, "\x00");
        if ($data === false) {
            unset($clients[$i]);
            continue;
        }
        
        if ($data) {
            sendNotification("Client message: $data");
        }
    }
}

fclose($server);