<?php

class OllamaClient
{
    private string $url = 'http://127.0.0.1:11434/api/chat';
    private string $model = 'qwen2.5:1.5b';

    public function chat(array $messages): string
    {
        $payload = json_encode([
            'model' => $this->model,
            'messages' => $messages,
            'stream' => false,
            'options' => [
                'temperature' => 0.7
            ]
        ], JSON_UNESCAPED_UNICODE);

        $context = stream_context_create([
            'http' => [
                'method' => 'POST',
                'header' => "Content-Type: application/json\r\n",
                'content' => $payload,
                'timeout' => 180,
                'ignore_errors' => true
            ]
        ]);

        $response = @file_get_contents(
            $this->url,
            false,
            $context
        );

        if ($response === false) {
            throw new RuntimeException(
                'Не удалось подключиться к Ollama.'
            );
        }

        $data = json_decode($response, true);

        if (!empty($data['error'])) {
            throw new RuntimeException($data['error']);
        }

        if (empty($data['message']['content'])) {
            throw new RuntimeException(
                'Модель не вернула ответ.'
            );
        }

        return trim($data['message']['content']);
    }
}
