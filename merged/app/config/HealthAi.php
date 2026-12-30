<?php

return [
    // Default: 'pollinations' (100% free, no API key required)
    // Optional overrides: 'gemini', 'huggingface', 'openai'
    'provider' => trim((string) (getenv('HEALTH_AI_PROVIDER') ?: 'pollinations')),

    // Free AI API (no API key required)
    'pollinations_url'   => trim((string) (getenv('HEALTH_AI_POLLINATIONS_URL') ?: 'https://text.pollinations.ai/')),
    'pollinations_model' => trim((string) (getenv('HEALTH_AI_POLLINATIONS_MODEL') ?: 'openai-fast')),

    // Official NIH MedlinePlus Health Topics API (free fallback if AI rate-limited)
    'medlineplus_endpoint' => 'https://wsearch.nlm.nih.gov/ws/query',

    // Optional key-based Health AI providers
    'gemini_api_key' => trim((string) (getenv('HEALTH_AI_GEMINI_API_KEY') ?: getenv('GEMINI_API_KEY') ?: '')),
    'gemini_model'   => trim((string) (getenv('HEALTH_AI_GEMINI_MODEL') ?: 'gemini-2.5-flash')),

    'hf_token' => trim((string) (getenv('HEALTH_AI_HF_TOKEN') ?: getenv('HF_TOKEN') ?: '')),
    'hf_model' => trim((string) (getenv('HEALTH_AI_HF_MODEL') ?: 'google/medgemma-4b-it')),

    'openai_url'   => trim((string) (getenv('HEALTH_AI_API_URL') ?: 'https://api.openai.com/v1/chat/completions')),
    'openai_key'   => trim((string) (getenv('HEALTH_AI_API_KEY') ?: '')),
    'openai_model' => trim((string) (getenv('HEALTH_AI_MODEL') ?: 'gpt-4o-mini')),
];
