<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Lead;
use App\Models\Message;
use App\Enums\LeadStage;
use App\Services\AiResponder;

class DemoChatController extends Controller
{
    public function send(Request $request)
    {
        $telefone = 'DEMO-CLIENTE'; // fixo
        $texto = trim($request->input('message'));

        if (!$texto) {
            return response()->json(['error' => 'Mensagem vazia'], 400);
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

        if ($lead->stage === LeadStage::START) {
            $lead->update(['stage' => LeadStage::OBJETIVO]);

            $reply = "Oi! 👋 Que bom falar contigo.
Você busca melhorar condicionamento, emagrecimento ou qualidade de vida?";
        } else {
            $reply = app(AiResponder::class)->reply($lead);
        }

        Message::create([
            'lead_id' => $lead->id,
            'role' => 'assistant',
            'content' => $reply,
        ]);

        return response()->json([
            'reply' => $reply,
            'stage' => $lead->stage->value,
        ]);
    }
}
