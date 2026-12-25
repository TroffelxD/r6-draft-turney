<?php

namespace App\Services\R6Data\Collection;

use DOMDocument;
use DOMElement;
use DOMXPath;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class SiegeCompetitionCollector
{
    public function collect(string $url): array
    {
        $response = Http::timeout(30)
            ->retry(2, 1000)
            ->withHeaders([
                'User-Agent' => 'Mozilla/5.0 R6TournamentSimulator/1.0',
                'Accept' => 'text/html,application/xhtml+xml',
            ])
            ->get($url);

        if (!$response->successful()) {
            throw new RuntimeException(
                "Could not fetch {$url}. HTTP {$response->status()}"
            );
        }

        $html = $response->body();

        return [
            'rosters' => $this->parseRosters($html),
            'player_stats' => $this->parsePlayerStats($html, $url),
        ];
    }

    private function parseRosters(string $html): array
    {
        [$xpath] = $this->dom($html);

        $heading = $this->findHeading($xpath, 'Participating teams');

        if (!$heading) {
            return [];
        }

        $rosters = [];
        $node = $heading->nextSibling;
        $currentTeam = null;

        while ($node) {
            if ($node instanceof DOMElement) {
                $tag = strtolower($node->tagName);
                $text = $this->clean($node->textContent);

                if (in_array($tag, ['h2', 'h3'], true) && $text !== '') {
                    if ($tag === 'h2' && !str_contains(
                        strtolower($text),
                        'participating'
                    )) {
                        break;
                    }

                    if ($tag === 'h3') {
                        $currentTeam = $text;

                        $rosters[$currentTeam] ??= [];
                    }
                }

                if ($currentTeam !== null) {
                    foreach ($node->getElementsByTagName('a') as $link) {
                        $name = $this->clean($link->textContent);
                        $href = $link->getAttribute('href');

                        if (
                            $name !== ''
                            && str_contains($href, '/players/')
                            && !in_array($name, $rosters[$currentTeam], true)
                        ) {
                            $rosters[$currentTeam][] = $name;
                        }
                    }
                }
            }

            $node = $node->nextSibling;
        }

        /*
         * Some modern pages wrap each team in container elements, so the
         * simple sibling parser above may not catch everything. Fallback:
         * collect team links and their nearest player links.
         */
        if (empty(array_filter($rosters))) {
            foreach ($xpath->query('//a[contains(@href, "/teams/")]') as $teamLink) {
                $teamName = $this->clean($teamLink->textContent);

                if ($teamName === '') {
                    continue;
                }

                $container = $teamLink->parentNode;

                for ($i = 0; $i < 3 && $container; $i++) {
                    $players = [];

                    if ($container instanceof DOMElement) {
                        foreach ($container->getElementsByTagName('a') as $a) {
                            if (str_contains($a->getAttribute('href'), '/players/')) {
                                $player = $this->clean($a->textContent);

                                if ($player !== '') {
                                    $players[] = $player;
                                }
                            }
                        }
                    }

                    if (count(array_unique($players)) >= 5) {
                        $rosters[$teamName] = array_values(
                            array_unique($players)
                        );
                        break;
                    }

                    $container = $container->parentNode;
                }
            }
        }

        return $rosters;
    }

    private function parsePlayerStats(string $html, string $sourceUrl): array
    {
        [$xpath] = $this->dom($html);

        /*
         * Locate the player table by its header labels instead of relying
         * on CSS class names, which makes this less fragile.
         */
        $table = null;

        foreach ($xpath->query('//table') as $candidate) {
            $header = strtolower(
                $this->clean(
                    $candidate->getElementsByTagName('thead')->item(0)?->textContent
                    ?? $candidate->textContent
                )
            );

            if (
                str_contains($header, 'rating')
                && str_contains($header, 'entry')
                && str_contains($header, 'kost')
                && str_contains($header, 'kpr')
            ) {
                $table = $candidate;
                break;
            }
        }

        if (!$table) {
            return [];
        }

        $stats = [];

        foreach ($table->getElementsByTagName('tr') as $row) {
            $cells = [];

            foreach ($row->childNodes as $child) {
                if (
                    $child instanceof DOMElement
                    && in_array(strtolower($child->tagName), ['td', 'th'], true)
                ) {
                    $cells[] = $this->clean($child->textContent);
                }
            }

            if (count($cells) < 10) {
                continue;
            }

            if (strtolower($cells[0]) === 'rating') {
                continue;
            }

            /*
             * Current SiegeGG order:
             * player | rating | KD | entry | maps | KOST | KPR | SRV |
             * 1vX | plants | disable | HS% | Atk | Def
             *
             * Depending on markup, the player may be its own first cell.
             */
            $player = $cells[0];
            $offset = 1;

            if (!is_numeric(str_replace(',', '.', $cells[1] ?? ''))) {
                continue;
            }

            [$kills, $deaths] = $this->parsePair($cells[$offset + 1] ?? '');
            [$entryKills, $entryDeaths] = $this->parsePair(
                $cells[$offset + 2] ?? ''
            );

            $stats[] = [
                'nickname' => $player,
                'external_player_id' => preg_match('~/players/(\d+)~', $xpath->evaluate('string(.//a[contains(@href,"/players/")]/@href)', $row), $matches)
                    ? 'sg-'.$matches[1] : null,
                'matches' => 0,
                'maps' => $this->int($cells[$offset + 3] ?? null),
                'rounds' => 0,
                'kills' => $kills,
                'deaths' => $deaths,
                'assists' => null,
                'kd' => $deaths > 0
                    ? round($kills / $deaths, 3)
                    : null,
                'kpr' => $this->float($cells[$offset + 5] ?? null),
                'dpr' => null,
                'entry_kills' => $entryKills,
                'entry_deaths' => $entryDeaths,
                'entry_balance' => $entryKills - $entryDeaths,
                'plants' => $this->int($cells[$offset + 8] ?? null),
                'clutches' => $this->int($cells[$offset + 7] ?? null),
                'kost' => $this->percent($cells[$offset + 4] ?? null),
                'survival_rate' => $this->percent(
                    $cells[$offset + 6] ?? null
                ),
                'headshot_percentage' => $this->percent(
                    $cells[$offset + 10] ?? null
                ),
                'rating' => $this->float($cells[$offset] ?? null),
                'rating_system' => 'siegegg',
                'source_name' => 'siegegg',
                'source_url' => $sourceUrl,
            ];
        }

        return $stats;
    }

    private function dom(string $html): array
    {
        $dom = new DOMDocument();

        libxml_use_internal_errors(true);
        $dom->loadHTML($html);
        libxml_clear_errors();

        return [new DOMXPath($dom), $dom];
    }

    private function findHeading(
        DOMXPath $xpath,
        string $needle
    ): ?DOMElement {
        foreach ($xpath->query('//h1|//h2|//h3') as $node) {
            if (
                $node instanceof DOMElement
                && str_contains(
                    strtolower($this->clean($node->textContent)),
                    strtolower($needle)
                )
            ) {
                return $node;
            }
        }

        return null;
    }

    private function parsePair(string $value): array
    {
        if (preg_match('/(\d+)\s*-\s*(\d+)/', $value, $m)) {
            return [(int) $m[1], (int) $m[2]];
        }

        return [0, 0];
    }

    private function clean(?string $value): string
    {
        return trim(
            preg_replace('/\s+/u', ' ', html_entity_decode($value ?? ''))
        );
    }

    private function percent(?string $value): ?float
    {
        if ($value === null || trim($value) === '') {
            return null;
        }

        return ((float) str_replace('%', '', $value)) / 100;
    }

    private function float(?string $value): ?float
    {
        if ($value === null || trim($value) === '') {
            return null;
        }

        return (float) str_replace(',', '.', $value);
    }

    private function int(?string $value): int
    {
        return (int) preg_replace('/[^\d-]/', '', $value ?? '0');
    }
}
