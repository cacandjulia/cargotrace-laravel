<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * Berita dari RSS Google News (tanpa API key), cakupan internasional.
 * Hanya judul, sumber, dan tautan. Bisa dicari dengan kata kunci dan dipilih edisi negaranya.
 */
class NewsService
{
    public const DEFAULT_QUERY = 'shipping OR freight OR cargo OR "container shipping" OR "air cargo" OR port OR "supply chain"';

    /** kode => [label, hl, gl, ceid] */
    public const REGIONS = [
        'world' => ['Dunia (Inggris)', 'en-US', 'US', 'US:en'],
        'gb'    => ['Inggris / Eropa', 'en-GB', 'GB', 'GB:en'],
        'sg'    => ['Asia (Singapura)', 'en-SG', 'SG', 'SG:en'],
        'in'    => ['India', 'en-IN', 'IN', 'IN:en'],
        'au'    => ['Australia', 'en-AU', 'AU', 'AU:en'],
        'id'    => ['Indonesia', 'id', 'ID', 'ID:id'],
    ];

    public function latest(int $limit = 6): array
    {
        return $this->search(null, 'world', $limit, '7d');
    }

    public function search(?string $q, string $region = 'world', int $limit = 20, string $within = '14d'): array
    {
        $region = isset(self::REGIONS[$region]) ? $region : 'world';
        [, $hl, $gl, $ceid] = self::REGIONS[$region];
        $q = trim((string) $q);
        $query = ($q !== '' ? $q : self::DEFAULT_QUERY).' when:'.$within;

        $key = 'news:'.md5($query.'|'.$region.'|'.$limit);
        $fresh = Cache::get($key.':fresh');
        if ($fresh !== null) {
            return $fresh;
        }

        try {
            $res = Http::timeout(6)->withHeaders(['User-Agent' => 'Mozilla/5.0 CargoTrace'])
                ->get('https://news.google.com/rss/search', ['q' => $query, 'hl' => $hl, 'gl' => $gl, 'ceid' => $ceid]);
            if ($res->successful()) {
                $items = $this->parse($res->body(), $limit);
                if ($items) {
                    Cache::put($key.':fresh', $items, now()->addMinutes(15));
                    Cache::forever($key.':stale', $items);

                    return $items;
                }
                if ($q !== '') {
                    return []; // pencarian valid tapi tidak ada hasil
                }
            }
        } catch (\Throwable $e) {
            // pakai data lama
        }

        return Cache::get($key.':stale', []);
    }

    private function parse(string $body, int $limit): array
    {
        $prev = libxml_use_internal_errors(true);
        $xml = simplexml_load_string($body, 'SimpleXMLElement', LIBXML_NOCDATA | LIBXML_NONET);
        libxml_clear_errors();
        libxml_use_internal_errors($prev);

        $items = [];
        if ($xml && isset($xml->channel->item)) {
            foreach ($xml->channel->item as $it) {
                $link = (string) $it->link;
                if (!preg_match('#^https?://#i', $link)) {
                    continue;
                }
                $source = trim((string) $it->source);
                $title = trim((string) $it->title);
                if ($source !== '' && str_ends_with($title, ' - '.$source)) {
                    $title = substr($title, 0, -strlen(' - '.$source));
                }
                try {
                    $when = Carbon::parse((string) $it->pubDate)->locale('id')->diffForHumans();
                } catch (\Throwable $e) {
                    $when = '';
                }
                $items[] = ['title' => $title, 'source' => $source, 'url' => $link, 'when' => $when];
                if (count($items) >= $limit) {
                    break;
                }
            }
        }

        return $items;
    }
}
