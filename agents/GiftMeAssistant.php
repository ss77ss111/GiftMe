<?php

require_once __DIR__ . '/OllamaClient.php';
require_once __DIR__ . '/GiftExpert.php';

class GiftMeAssistant
{
    private OllamaClient $ai;
    private GiftExpert $expert;

    public function __construct()
    {
        $this->ai = new OllamaClient();
        $this->expert = new GiftExpert();
    }

    public function respond(string $message, array $profile = []): array
    {
        $systemPrompt = <<<'PROMPT'
Ты — GiftMe Assistant, интеллектуальный помощник по подбору подарков.

Понимай обычную человеческую речь, разговорные выражения, сокращения,
опечатки, пропущенные буквы и ошибки в словах.

Примеры:
- "девушке", "девушку", "девущке", "для своей девушки" = "девушка"
- "маме", "мамочке", "для мамы" = "мама"
- "парню", "парня", "для своего парня" = "парень"
- "до трёх тысяч", "3к", "максимум 3000" = 3000
- "две тысячи", "2 тыщи" = 2000

Извлеки из сообщения:
- получателя;
- интересы;
- максимальный бюджет в рублях;
- повод.

Учитывай предыдущий профиль пользователя.
Не придумывай интересы и повод, если пользователь их не называл.
Если пользователь исправляет информацию, используй новое значение.

Если получатель или бюджет неизвестны, задай один уточняющий вопрос.
Если получатель и бюджет известны, ready = true.

Верни только JSON:
{
  "recipient": "девушка или парень или мама или папа или мужчина или женщина или друг или null",
  "interests": [],
  "budget": null,
  "occasion": null,
  "ready": false,
  "question": "уточняющий вопрос"
}

Отвечай на русском языке. Не добавляй Markdown.
PROMPT;

        $response = $this->ai->chat([
            [
                'role' => 'system',
                'content' => $systemPrompt
            ],
            [
                'role' => 'user',
                'content' => "Предыдущий профиль:\n"
                    . json_encode($profile, JSON_UNESCAPED_UNICODE)
                    . "\n\nНовое сообщение:\n"
                    . $message
            ]
        ]);

        $cleanResponse = preg_replace(
            '/^```(?:json)?\s*|\s*```$/i',
            '',
            trim($response)
        );

        $data = json_decode($cleanResponse, true);

        if (!is_array($data)) {
            return [
                'message' => $response,
                'profile' => $profile,
                'recommendations' => []
            ];
        }

        $recipientText = mb_strtolower(
            (string) ($data['recipient'] ?? '')
        );

        $recipient = $profile['recipient'] ?? null;

        $recipientVariants = [
            'девушка' => ['девуш', 'девоч', 'девушк'],
            'парень' => ['парн', 'молодого человека'],
            'мама' => ['мам'],
            'папа' => ['пап'],
            'мужчина' => ['мужчин', 'мужик'],
            'женщина' => ['женщин'],
            'друг' => ['друг']
        ];

        foreach ($recipientVariants as $person => $variants) {
            foreach ($variants as $variant) {
                if (str_contains($recipientText, $variant)) {
                    $recipient = $person;
                    break 2;
                }
            }
        }

        $interests = $data['interests'] ?? $profile['interests'] ?? [];

        if (!is_array($interests)) {
            $interests = [];
        }

        $budget = $data['budget'] ?? $profile['budget'] ?? null;
        $occasion = $data['occasion'] ?? $profile['occasion'] ?? null;

        $profile = [
            'recipient' => $recipient,
            'interests' => $interests,
            'budget' => $budget,
            'occasion' => $occasion
        ];

        if ($recipient === null || $budget === null || !($data['ready'] ?? false)) {
            return [
                'message' => $data['question'] ?: 'Уточни, пожалуйста, для кого выбираем подарок и какой бюджет?',
                'profile' => $profile,
                'recommendations' => []
            ];
        }

        $expertRequest = "Подбери подарок для: "
            . $recipient
            . ". Интересы: "
            . implode(', ', $interests)
            . ". Бюджет: "
            . $budget
            . " рублей. Повод: "
            . ($occasion ?? 'не указан');

        $expertAnswer = $this->expert->analyze(
            $expertRequest,
            $profile
        );

        return [
            'message' => $expertAnswer,
            'profile' => $profile,
            'recommendations' => $expertAnswer
        ];
    }
}