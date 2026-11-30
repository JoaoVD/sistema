<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Throwable;

class SiteAuditor
{
    private const SOCIAL_HOSTS = ['instagram.com', 'facebook.com', 'fb.com', 'linktr.ee', 'wa.me', 'api.whatsapp.com'];

    /**
     * @return array{has_site:bool, reachable:bool, https:bool, mobile_viewport:bool, copyright_year:?int, third_party:list<string>, error:?string, social?:string}
     */
    public function audit(?string $url): array
    {
        $result = [
            'has_site' => false, 'reachable' => false, 'https' => false, 'mobile_viewport' => false,
            'copyright_year' => null, 'third_party' => [], 'error' => null, 'unverified' => false,
        ];

        $url = trim((string) $url);
        if ($url === '') {
            return $result;
        }

        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        if ($this->hostMatches($host, self::SOCIAL_HOSTS)) {
            $result['social'] = $url;
            $result['third_party'] = $this->thirdParty($url, '');

            return $result;
        }

        $result['has_site'] = true;

        try {
            $finalUrl = $url;
            $response = Http::withUserAgent('Mozilla/5.0 (compatible; SiteCheck/1.0)')
                ->timeout(10)
                ->connectTimeout(5)
                ->withOptions([
                    'allow_redirects' => [
                        'max' => 5,
                        'track_redirects' => true,
                        'on_redirect' => function ($request, $response, $uri) use (&$finalUrl) {
                            $finalUrl = (string) $uri;
                        },
                    ],
                ])
                ->get($url);
        } catch (Throwable $e) {
            $result['error'] = mb_substr($e->getMessage(), 0, 200);
            // Erro de certificado: não dá para afirmar que o site "não abre" para quem visita.
            $result['unverified'] = (bool) preg_match('/ssl|certificate|cURL error (35|51|58|60)\b/i', $e->getMessage());
            $result['third_party'] = $this->thirdParty($url, '');

            return $result;
        }

        if ($response->status() >= 400) {
            $result['error'] = 'HTTP '.$response->status();
            // 401/403/429/503 costumam ser bloqueio anti-robô (Cloudflare/WAF): o site pode abrir para pessoas.
            $result['unverified'] = in_array($response->status(), [401, 403, 406, 429, 503], true);
            $result['third_party'] = $this->thirdParty($url, '');

            return $result;
        }

        $html = (string) $response->body();
        $result['reachable'] = true;
        $result['https'] = str_starts_with(strtolower($finalUrl), 'https://');
        $result['mobile_viewport'] = (bool) preg_match('/<meta[^>]+name=["\']?viewport/i', $html);
        $result['copyright_year'] = $this->copyrightYear($html);
        $result['third_party'] = $this->thirdParty($url, $html);
        $result['site_title'] = $this->clean(preg_match('/<title[^>]*>(.*?)<\/title>/is', $html, $t) ? $t[1] : null);
        $result['site_description'] = $this->clean(
            preg_match('/<meta[^>]+name=["\']description["\'][^>]*content=["\']([^"\']*)/i', $html, $d) ? $d[1] : null
        );

        return $result;
    }

    private function clean(?string $text): ?string
    {
        if ($text === null) {
            return null;
        }
        $text = trim(preg_replace('/\s+/u', ' ', html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8')));

        return $text === '' ? null : mb_substr($text, 0, 160);
    }

    private function hostMatches(string $host, array $domains): bool
    {
        foreach ($domains as $domain) {
            if ($host === $domain || str_ends_with($host, '.'.$domain)) {
                return true;
            }
        }

        return false;
    }

    private function copyrightYear(string $html): ?int
    {
        preg_match_all('/(?:©|&copy;|copyright)\D{0,20}((?:19|20)\d{2})/iu', $html, $m);

        return $m[1] ? max(array_map('intval', $m[1])) : null;
    }

    /**
     * @return list<string>
     */
    private function thirdParty(string $url, string $html): array
    {
        $haystack = strtolower($url.' '.$html);
        $found = [];
        foreach (config('prospect.third_party', []) as $domain => $label) {
            if (str_contains($haystack, strtolower($domain))) {
                $found[] = $label;
            }
        }

        return array_values(array_unique($found));
    }
}
