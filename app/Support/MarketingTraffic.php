<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Builder;

class MarketingTraffic
{
    // Identifiable automation only. Generic browser signatures are not sufficient evidence.
    public const BOT_PATTERN = 'GPTBot|Amazonbot|PetalBot|Reflectionbot|PlayStore-Google|Googlebot|bingbot|BingPreview|facebookexternalhit|Facebot|meta-externalagent|meta-externalfetch|Twitterbot|LinkedInBot|WhatsApp|TelegramBot|crawler|spider|HeadlessChrome|python-requests|curl/|wget/|Go-http-client|axios/|node-fetch|facebookcatalog|bytespider|semrush|ahrefs|uptimerobot|ClaudeBot|CCBot|Applebot|Bytespider|OAI-SearchBot|PerplexityBot|DataForSeoBot|DotBot|MJ12bot|Sogou|YandexBot';

    public static function isBot(?string $agent): bool
    {
        return (bool) preg_match('~'.self::BOT_PATTERN.'~i', (string) $agent);
    }

    public static function humans(Builder $query, string $column = 'user_agent'): Builder
    {
        return $query->where(function ($q) use ($column) {
            $q->whereNull($column)->orWhereRaw($column.' NOT REGEXP ?', [self::BOT_PATTERN]);
        });
    }

    public static function bots(Builder $query, string $column = 'user_agent'): Builder
    {
        return $query->whereRaw($column.' REGEXP ?', [self::BOT_PATTERN]);
    }

    public static function botName(?string $agent): string
    {
        foreach (['GPTBot','Amazonbot','PetalBot','Reflectionbot','PlayStore-Google','Googlebot','bingbot','facebookexternalhit','Facebot','meta-externalagent','ClaudeBot','CCBot','Applebot','OAI-SearchBot','PerplexityBot'] as $name) {
            if (stripos((string) $agent, $name) !== false) return $name;
        }
        return 'Other identified crawler';
    }
}
