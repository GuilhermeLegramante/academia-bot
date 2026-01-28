<?php

namespace App\Enums;

enum LeadStage: string
{
    case START = 'start';
    case OBJETIVO = 'objetivo';
    case APRESENTACAO = 'apresentacao';
    case CTA = 'cta';
    case AGENDAMENTO = 'agendamento';
    case CONFIRMADO = 'confirmado';
    case HUMANO = 'humano';
}
