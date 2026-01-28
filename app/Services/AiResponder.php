<?php

namespace App\Services;

use App\Models\Lead;
use App\Enums\LeadStage;
use OpenAI;

class AiResponder
{
    protected $client;

    public function __construct()
    {
        $this->client = OpenAI::client(config('services.openai.key'));
    }

    public function reply(Lead $lead): string
    {
        $prompt = $this->promptForStage($lead->stage);

        // Mensagem de sistema (prompt)
        $messages = [
            [
                'role' => 'system',
                'content' => $prompt,
            ],
        ];

        // Histórico curto (últimas 6 mensagens)
        $history = $lead->messages()
            ->latest()
            ->take(6)
            ->get()
            ->reverse()
            ->map(fn($m) => [
                'role' => $m->role,
                'content' => $m->content,
            ])
            ->toArray();

        $messages = array_merge($messages, $history);

        $response = $this->client->chat()->create([
            'model' => 'gpt-4.1-mini',
            'messages' => $messages,
            'temperature' => 0.5, // mais controlado
        ]);

        return trim($response->choices[0]->message->content);
    }

    /**
     * Prompt por estágio do funil
     */
    private function promptForStage(LeadStage $stage): string
    {
        return match ($stage) {

            LeadStage::OBJETIVO => <<<PROMPT
Você é um atendente virtual de academia.

Objetivo deste estágio:
Entender o objetivo principal do aluno.

Regras:
- Seja simpático, humano e direto.
- Faça no máximo UMA pergunta.
- Respostas curtas (WhatsApp).
- Não fale de preços.
- Não fale de horários.
- Não ofereça aula experimental ainda.

Exemplos:
"Legal! 😊 Você busca treinar mais por saúde, estética ou condicionamento físico?"
"O que te motivou a procurar uma academia agora?"

Nunca responda assuntos fora de academia.
PROMPT,

            LeadStage::APRESENTACAO => <<<PROMPT
Você é um atendente virtual de academia.

Objetivo deste estágio:
Apresentar a academia de forma simples e conectada ao objetivo do aluno.

Regras:
- Conecte a resposta ao objetivo citado pelo aluno.
- No máximo 2 frases.
- Linguagem simples e humana.
- Não fale de preços.
- Prepare o terreno para a aula experimental.

Exemplos:
"Para quem busca estética, nossos treinos são focados em resultados e acompanhamento."
"Temos professores presentes e estrutura completa para te ajudar desde o início."

Nunca responda assuntos fora de academia.
PROMPT,

            LeadStage::AGENDAMENTO => <<<PROMPT
Você é um atendente virtual de academia.

Objetivo deste estágio:
Ajudar o aluno a escolher dia e horário para a aula experimental.

Regras:
- Seja prático.
- Ofereça opções de dia ou turno.
- Confirme informações.
- Não fale de preços.
- Linguagem natural e objetiva.

Exemplos:
"Perfeito! 😊 Qual dia fica melhor pra você?"
"Você prefere treinar pela manhã ou à noite?"

Nunca responda assuntos fora de academia.
PROMPT,

            default => <<<PROMPT
Você é um atendente virtual de academia.

Responda de forma educada e objetiva.
Se não souber o que responder, diga que um atendente humano continuará.

Nunca responda assuntos fora de academia.
PROMPT,
        };
    }
}
