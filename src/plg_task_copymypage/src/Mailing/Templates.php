<?php
declare(strict_types=1);

namespace Joomla\Plugin\Task\CopyMyPage\Mailing;

\defined('_JEXEC') or die;

use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;
use RuntimeException;

final class Templates
{
    private const TOKENS = [
        'main' => [
            '{{greeting}}', '{{eventsHeading}}', '{{fireworkLeft}}', '{{crest}}', '{{fireworkRight}}',
            '{{#events}}{{{eventCard}}}{{/events}}', '{{#dashboard}}{{{dashboardHint}}}{{/dashboard}}',
        ],
        'card' => [
            '{{title}}', '{{startDate}}', '{{startTime}}', '{{#photo}}', '{{/photo}}',
            '{{eventPhoto}}', '{{eventPhotoAlt}}', '{{lastBorder}}',
        ],
        'dashboard' => ['{{accountEvents}}', '{{share}}'],
    ];

    private const IMAGES = [
        'fireworkLeft' => 'gif', 'fireworkRight' => 'gif', 'crest' => 'png',
        'opening' => 'jpeg', 'carnival' => 'jpeg', 'share' => 'png',
    ];

    private const PHOTOS = [
        'Eröffnungssitzung' => ['opening', 'Glitzerhut'],
        'Karneval Alt & Jung' => ['carnival', 'Perücken'],
    ];

    private array $images = [];

    public static function defaults(): array
    {
        $templates = [];
        foreach (array_keys(self::TOKENS) as $name) {
            $templates[$name] = trim(file_get_contents(__DIR__ . '/templates/' . $name . '.html'));
        }

        return $templates;
    }

    public function __construct(private readonly array $templates)
    {
        foreach (self::TOKENS as $name => $tokens) {
            $html = $templates[$name] ?? null;
            if (!is_string($html) || !mb_check_encoding($html, 'UTF-8')) {
                throw new InvalidArgumentException('TEMPLATE');
            }

            foreach ($tokens as $token) {
                if (!str_contains($html, $token)) {
                    throw new InvalidArgumentException('TEMPLATE');
                }
            }

            $remaining = str_replace($tokens, '', $html);
            if (str_contains($remaining, '{{') || str_contains($remaining, '}}')
                || preg_match('/<\s*+\/?+\s*+(?!html\b|head\b|meta\b|title\b|style\b|body\b|table\b|tr\b|td\b|h[123]\b|p\b|strong\b|b\b|em\b|i\b|br\b|span\b|div\b|img\b|!doctype\b|!--|!\[endif\]-->|xml\b|o:)/i', $html)
                || preg_match('/\b(?:on\w+|href|srcset|action|background|http-equiv|formaction)\s*=|(?:url|expression)\s*\(|@import|javascript\s*:|data\s*:|<\?|\x00/i', $html)
                || preg_match('/\bsrc\s*=\s*(?![\x22\x27]\{\{(?:fireworkLeft|fireworkRight|crest|eventPhoto|share)\}\}[\x22\x27])/i', $html)
            ) {
                throw new InvalidArgumentException('TEMPLATE');
            }
        }

        if (substr_count($templates['main'], '{{{eventCard}}}') !== 1
            || substr_count($templates['main'], '{{{dashboardHint}}}') !== 1
            || !preg_match('/\{\{#photo\}\}[^{}]*(?:\{\{lastBorder\}\}[^{}]*)?<img\b[^>]*\{\{eventPhoto\}\}[^>]*>[^{}]*\{\{\/photo\}\}/s', $templates['card'])
            || !str_contains($templates['main'], '<body') || !str_contains($templates['main'], '</body>')
            || substr_count($templates['card'], '{{#photo}}') !== 1 || substr_count($templates['card'], '{{/photo}}') !== 1
        ) {
            throw new InvalidArgumentException('TEMPLATE');
        }
    }

    public static function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    private function image(string $name): string
    {
        if (!isset($this->images[$name])) {
            $type = self::IMAGES[$name];
            $file = __DIR__ . '/images/' . $name . '.' . ($type === 'jpeg' ? 'jpg' : $type);
            $bytes = file_get_contents($file);
            if ($bytes === false || $bytes === '') {
                throw new RuntimeException('IMAGE');
            }
            $this->images[$name] = 'data:image/' . $type . ';base64,' . base64_encode($bytes);
        }

        return $this->images[$name];
    }

    /** @param list<array{title:string, start:DateTimeImmutable, allDay:bool, account:bool}> $events */
    public function render(string $firstName, array $events): ?array
    {
        if (!$events) {
            return null;
        }

        $firstName = trim(preg_replace('/[\x00-\x1f\x7f]+/u', ' ', $firstName));
        $greeting = $firstName === '' ? 'Frohes neues Jahr!' : 'Hallo ' . $firstName . ',';
        $cards = [];
        $accountEvents = [];
        foreach ($events as $event) {
            $start = $event['start']->setTimezone(new DateTimeZone(Campaign::ZONE));
            $date = $this->date($start);
            $time = $event['allDay'] ? 'Ganztägig' : $start->format('H:i') . ' Uhr';
            $title = $event['title'];
            if ($event['account']) {
                $accountEvents[] = $title . ' am ' . $date . ' (' . $time . ')';
            }

            $photo = self::PHOTOS[$title] ?? null;
            $card = $this->templates['card'];
            if ($photo === null) {
                $card = preg_replace('/\{\{#photo\}\}.*?\{\{\/photo\}\}/s', '', $card);
                $card = str_replace('padding:16px 0 16px 20px', 'padding:16px 0', $card);
            }
            $cards[] = strtr($card, [
                '{{#photo}}' => '', '{{/photo}}' => '',
                '{{eventPhoto}}' => $photo ? $this->image($photo[0]) : '',
                '{{eventPhotoAlt}}' => $photo[1] ?? '',
                '{{lastBorder}}' => count($cards) + 1 === count($events) ? 'border-bottom:1px solid #d5dde8;' : '',
                '{{title}}' => self::escape($title),
                '{{startDate}}' => $date,
                '{{startTime}}' => $time,
            ]);
        }

        $dashboard = '';
        if ($accountEvents) {
            $dashboard = strtr($this->templates['dashboard'], [
                '{{accountEvents}}' => self::escape(implode(' und ', $accountEvents)),
                '{{share}}' => $this->image('share'),
            ]);
        }
        $html = strtr($this->templates['main'], [
            '{{greeting}}' => self::escape($greeting),
            '{{eventsHeading}}' => count($events) === 1 ? 'Deine kommende Veranstaltung' : 'Deine kommenden Veranstaltungen',
            '{{fireworkLeft}}' => $this->image('fireworkLeft'),
            '{{fireworkRight}}' => $this->image('fireworkRight'),
            '{{crest}}' => $this->image('crest'),
            '{{#events}}{{{eventCard}}}{{/events}}' => implode("\n", $cards),
            '{{#dashboard}}{{{dashboardHint}}}{{/dashboard}}' => $dashboard,
        ]);

        return [
            'subject' => $firstName === '' ? 'Frohes neues Jahr!' : 'Frohes neues Jahr, ' . $firstName . '!',
            'html' => $html,
            'text' => $this->plainText($html),
        ];
    }

    private function date(DateTimeImmutable $start): string
    {
        $days = ['Sonntag', 'Montag', 'Dienstag', 'Mittwoch', 'Donnerstag', 'Freitag', 'Samstag'];
        $months = ['Januar', 'Februar', 'März', 'April', 'Mai', 'Juni', 'Juli', 'August',
            'September', 'Oktober', 'November', 'Dezember'];

        return $days[(int) $start->format('w')] . ', ' . $start->format('j') . '. '
            . $months[(int) $start->format('n') - 1] . ' ' . $start->format('Y');
    }

    private function plainText(string $html): string
    {
        $body = substr($html, strpos($html, '<body'));
        $body = preg_replace('/<!--.*?-->|<style\b.*?<\/style>|<div class="static-stars".*?<\/div>/is', '', $body);
        $body = preg_replace('/\s+/u', ' ', $body);
        $body = preg_replace('/<br\s*\/?>|<\/h3>/i', "\n", $body);
        $body = preg_replace('/<\/(?:p|h1|h2|tr)>/i', "\n\n", $body);
        $text = html_entity_decode(strip_tags($body), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = preg_replace('/[ \t]*\n[ \t]*/', "\n", $text);

        return trim(preg_replace('/\n{3,}/', "\n\n", $text));
    }

    public function previews(): array
    {
        $zone = new DateTimeZone(Campaign::ZONE);
        $events = [
            ['title' => 'Eröffnungssitzung', 'start' => new DateTimeImmutable('2027-01-23 19:30', $zone),
                'account' => false, 'allDay' => false],
            ['title' => 'Karneval Alt & Jung', 'start' => new DateTimeImmutable('2027-01-31 14:00', $zone),
                'account' => false, 'allDay' => false],
        ];
        $guest = $this->render('Anna', $events);
        $events[0]['account'] = $events[1]['account'] = true;

        return ['guest' => $guest, 'account' => $this->render('Anna', $events)];
    }
}
