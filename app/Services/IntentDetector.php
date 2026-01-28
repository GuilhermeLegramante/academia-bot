<?php

namespace App\Services;

class IntentDetector
{
    public function wantsTrial(string $text): bool
    {
        return preg_match(
            '/(aula|experimental|teste|conhecer|visitar|experimentar)/i',
            $text
        );
    }

    public function wantsHuman(string $text): bool
    {
        return preg_match(
            '/(atendente|humano|pessoa|falar com alguém|telefone)/i',
            $text
        );
    }

    public function isOffTopic(string $text): bool
    {
        return preg_match(
            '/(política|religião|bitcoin|sexo|jogo|aposta)/i',
            $text
        );
    }
}
