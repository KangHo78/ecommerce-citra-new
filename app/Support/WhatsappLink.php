<?php

namespace App\Support;

/** Tautan WhatsApp toko (setting social_whatsapp) dengan pesan pembuka. */
final class WhatsappLink
{
    /** @return string tautan, atau string kosong bila WhatsApp toko belum diatur */
    public static function withText(?string $baseUrl, string $message): string
    {
        $baseUrl = trim((string) $baseUrl);
        if ($baseUrl === '') {
            return '';
        }

        return $baseUrl.(str_contains($baseUrl, '?') ? '&' : '?').http_build_query(['text' => $message], '', '&', PHP_QUERY_RFC3986);
    }
}
