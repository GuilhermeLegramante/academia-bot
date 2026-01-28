<?php

namespace App\Http\Controllers;

use App\Enums\LeadStage;
use App\Models\Lead;
use App\Models\Message;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use App\Services\AiResponder;
use App\Services\IntentDetector;

class WhatsAppWebhookController extends Controller
{
    //     public function handle(Request $request)
    //     {
    //         $telefone = $request->input('phone');
    //         $texto = trim($request->input('text.message'));

    //         if (!$telefone || !$texto || strlen($texto) < 4) {
    //             return response()->json(['status' => 'ignored']);
    //         }

    //         $lead = Lead::firstOrCreate(
    //             ['telefone' => $telefone],
    //             ['stage' => LeadStage::START]
    //         );

    //         Message::create([
    //             'lead_id' => $lead->id,
    //             'role' => 'user',
    //             'content' => $texto,
    //         ]);

    //         $intent = app(IntentDetector::class);

    //         // 🚨 HUMANO
    //         if ($intent->wantsHuman($texto) || $intent->isOffTopic($texto)) {
    //             $lead->update(['stage' => LeadStage::HUMANO]);

    //             $resposta = "Perfeito 😊 Vou te encaminhar para um atendente humano.";
    //             $this->sendWhatsAppMessage($telefone, $resposta);

    //             return response()->json(['status' => 'handoff']);
    //         }

    //         // ⚡ PULO DE FUNIL
    //         if ($intent->wantsTrial($texto)) {
    //             $lead->update(['stage' => LeadStage::AGENDAMENTO]);
    //         }

    //         $resposta = null;

    //         switch ($lead->stage) {

    //             case LeadStage::START:
    //                 $resposta = "Oi! 👋 Que bom falar contigo.
    // O que você busca hoje: saúde, estética ou condicionamento físico?";
    //                 $lead->update(['stage' => LeadStage::OBJETIVO]);
    //                 break;

    //             case LeadStage::OBJETIVO:
    //             case LeadStage::APRESENTACAO:
    //             case LeadStage::AGENDAMENTO:
    //                 $resposta = app(AiResponder::class)->reply($lead);
    //                 break;

    //             case LeadStage::CTA:
    //                 $resposta = "Que tal fazer uma aula experimental gratuita pra conhecer a academia? 😊";
    //                 $lead->update(['stage' => LeadStage::AGENDAMENTO]);
    //                 break;

    //             case LeadStage::CONFIRMADO:
    //                 $resposta = "Aula confirmada! 🙌 Qualquer dúvida é só me chamar.";
    //                 break;
    //         }

    //         Message::create([
    //             'lead_id' => $lead->id,
    //             'role' => 'assistant',
    //             'content' => $resposta,
    //         ]);

    //         $this->sendWhatsAppMessage($telefone, $resposta);

    //         return response()->json(['status' => 'ok']);
    //     }

    public function handle(Request $request)
    {
        $isDemo = $request->boolean('demo'); // ⭐

        $telefone = $request->input('phone', '55999999999'); // ⭐ fallback demo
        $texto = trim($request->input('text.message') ?? $request->input('message'));

        if (!$texto || strlen($texto) < 2) {
            return response()->json(['status' => 'ignored']);
        }

        $lead = Lead::firstOrCreate(
            ['telefone' => $telefone],
            ['stage' => LeadStage::START]
        );

        Message::create([
            'lead_id' => $lead->id,
            'role' => 'user',
            'content' => $texto,
        ]);

        $intent = app(IntentDetector::class);

        // 🚨 HUMANO
        if ($intent->wantsHuman($texto) || $intent->isOffTopic($texto)) {
            $lead->update(['stage' => LeadStage::HUMANO]);
            $resposta = "Perfeito 😊 Vou te encaminhar para um atendente humano.";

            if (!$isDemo) {
                $this->sendWhatsAppMessage($telefone, $resposta);
            }

            return response()->json([
                'reply' => $resposta,
                'status' => 'handoff'
            ]);
        }

        // ⚡ PULO DE FUNIL
        if ($intent->wantsTrial($texto)) {
            $lead->update(['stage' => LeadStage::AGENDAMENTO]);
        }

        switch ($lead->stage) {

            case LeadStage::START:
                $resposta = "Oi! 👋 Que bom falar contigo 😊
O que você busca hoje: saúde, estética ou condicionamento físico?";
                $lead->update(['stage' => LeadStage::OBJETIVO]);
                break;

            case LeadStage::OBJETIVO:
            case LeadStage::APRESENTACAO:
            case LeadStage::AGENDAMENTO:
                $resposta = app(AiResponder::class)->reply($lead);
                break;

            case LeadStage::CTA:
                $resposta = "Que tal fazer uma aula experimental gratuita pra conhecer a academia? 😊";
                $lead->update(['stage' => LeadStage::AGENDAMENTO]);
                break;

            case LeadStage::CONFIRMADO:
                $resposta = "Aula confirmada! 🙌 Qualquer dúvida é só me chamar.";
                break;

            default:
                $resposta = "Vou te encaminhar para um atendente humano 😊";
        }

        Message::create([
            'lead_id' => $lead->id,
            'role' => 'assistant',
            'content' => $resposta,
        ]);

        if (!$isDemo) {
            $this->sendWhatsAppMessage($telefone, $resposta);
        }

        // ⭐ AGORA RETORNA A RESPOSTA PRA UI
        return response()->json([
            'reply' => $resposta,
            'stage' => $lead->stage->value
        ]);
    }

    private function sendWhatsAppMessage(string $telefone, string $mensagem): void
    {
        Http::withToken(config('services.zapi.token'))
            ->post(
                config('services.zapi.url') . '/send-text',
                [
                    'phone' => $telefone,
                    'message' => $mensagem,
                ]
            );
    }
}
