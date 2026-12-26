<?php

namespace App\Enums;

enum LlmProvider: string
{
    case OpenAi = 'openai';
    case Gemini = 'gemini';
    case Anthropic = 'anthropic';
    case Fake = 'fake';
}
