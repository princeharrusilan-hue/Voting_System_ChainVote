<?php

namespace App\Enums;

enum ChatSource: string
{
    case Claude = 'claude';
    case Faq = 'faq';
    case Fallback = 'fallback';
    case Refused = 'refused';

    public function label(): string
    {
        return match ($this) {
            self::Claude => 'Claude API',
            self::Faq => 'FAQ match',
            self::Fallback => 'Fallback',
            self::Refused => 'Guardrail refusal',
        };
    }
}
