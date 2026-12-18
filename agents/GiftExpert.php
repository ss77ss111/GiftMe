<?php

require_once __DIR__ . '/OllamaClient.php';

class GiftExpert
{
    private OllamaClient $ai;

    public function __construct()
    {
        $this->ai = new OllamaClient();
    }

    public function analyze(string $request, array $profile = []): string
    {
        $catalogPath = __DIR__ . '/../data/gifts.json';

        $catalog = json_decode(
            file_get_contents($catalogPath),
            true
        );

        if (!is_array($catalog)) {
            throw new RuntimeException('Не удалось загрузить каталог подарков.');
        }

        $budget = $profile['budget'] ?? null;
        $recipient = mb_strtolower(trim($profile['recipient'] ?? ''));

        $interests = array_map(
            'mb_strtolower',
            is_array($profile['interests'] ?? null)
                ? $profile['interests']
                : []
        );

        // Проверяем товары по бюджету и получателю.
        $eligibleGifts = [];

        foreach ($catalog as $index => $gift) {
            if ($budget !== null && $gift['price'] > $budget) {
                continue;
            }

            if (
                $recipient !== '' &&
                !in_array($recipient, $gift['recipients'], true)
            ) {
                continue;
            }

            $gift['id'] = $index;
            $eligibleGifts[] = $gift;
        }

        if (empty($eligibleGifts)) {
            return 'В каталоге пока нет подарков, подходящих под указанные условия. Попробуйте увеличить бюджет или изменить получателя.';
        }

        // Ищем совпадения по интересам.
        $matchedGifts = [];

        foreach ($eligibleGifts as $gift) {
            $giftInterests = array_map(
                'mb_strtolower',
                array_merge($gift['interests'], [$gift['category']])
            );

            foreach ($interests as $interest) {
                foreach ($giftInterests as $giftInterest) {
                    if (
                        str_contains($giftInterest, $interest) ||
                        str_contains($interest, $giftInterest)
                    ) {
                        $matchedGifts[] = $gift;
                        break 2;
                    }
                }
            }
        }

        // Если совпадений по интересам нет,
        // используем все товары по бюджету и получателю.
        if (empty($matchedGifts)) {
            $matchedGifts = $eligibleGifts;
        }

        // Нейросеть выбирает товары только по их ID.
        $systemPrompt = <<<'PROMPT'
Ты — GiftExpert, интеллектуальный агент по подбору подарков.

Тебе передан список разрешённых товаров с уникальными ID.

Выбери до трёх наиболее подходящих товаров.
Учитывай получателя, бюджет и интересы.

Верни исключительно JSON:
{
  "selected_ids": [0, 1, 2]
}

Используй только ID из переданного списка.
Не придумывай новые ID.
Не добавляй пояснения и Markdown.
PROMPT;

        $response = $this->ai->chat([
            [
                'role' => 'system',
                'content' => $systemPrompt
            ],
            [
                'role' => 'user',
                'content' => "Запрос:\n"
                    . $request
                    . "\nПрофиль:\n"
                    . json_encode($profile, JSON_UNESCAPED_UNICODE)
                    . "\nРазрешённые товары:\n"
                    . json_encode($matchedGifts, JSON_UNESCAPED_UNICODE)
            ]
        ]);

        $cleanResponse = preg_replace(
            '/^```(?:json)?\s*|\s*```$/i',
            '',
            trim($response)
        );

        $selection = json_decode($cleanResponse, true);

        $selectedIds = is_array($selection)
            && is_array($selection['selected_ids'] ?? null)
                ? $selection['selected_ids']
                : [];

        // Проверяем, что нейросеть выбрала только разрешённые ID.
        $allowedIds = array_column($matchedGifts, 'id');

        $selectedIds = array_values(array_unique(array_filter(
            $selectedIds,
            fn($id) => is_int($id) && in_array($id, $allowedIds, true)
        )));

        // Если ответ нейросети некорректен, используем первый подходящий товар.
        if (empty($selectedIds)) {
            $selectedIds = [$matchedGifts[0]['id']];
        }

        $selectedIds = array_slice($selectedIds, 0, 3);

        $result = [];

        foreach ($selectedIds as $id) {
            foreach ($matchedGifts as $gift) {
                if ($gift['id'] !== $id) {
                    continue;
                }

                $reason = 'Подходит по получателю и указанному бюджету.';

                $matchingInterests = array_intersect(
                    $interests,
                    array_map('mb_strtolower', $gift['interests'])
                );

                if (!empty($matchingInterests)) {
                    $reason = 'Связан с указанными интересами: '
                        . implode(', ', $matchingInterests) . '.';
                }

                $result[] = $gift['name']
                    . "\nЦена: " . $gift['price'] . " руб."
                    . "\nПочему подходит: " . $reason;

                break;
            }
        }

        return implode("\n\n", $result);
    }
}