<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/AdminSchema.php';

final class AdminDashboard
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::getConnexion();
    }

    /** Sidebar badges + hero summary + "seats filled" ring. One query. */
    public static function shellBadges(): array
    {
        $db   = Database::getConnexion();
        $day0 = new DateTimeImmutable('today');
        $now  = (new DateTimeImmutable('now'))->format('Y-m-d H:i:s');

        $st = $db->prepare(
            "SELECT
               (SELECT COUNT(*) FROM events e WHERE " . AdminSchema::EVENT_STATUS . " = :pending) AS moderation,
               (SELECT COUNT(*) FROM events e WHERE e.start_datetime >= :day_start AND e.start_datetime < :day_end) AS today,
               (SELECT COUNT(*) FROM event_payments p WHERE p.payment_status = 'pending') AS payments,
               (SELECT COALESCE(SUM(e.capacity), 0) FROM events e WHERE e.start_datetime >= :now1) AS seats_total,
               (SELECT COUNT(*) FROM event_participations ep JOIN events e ON e.id = ep.event_id
                 WHERE e.start_datetime >= :now2 AND ep.status = 'registered') AS seats_filled"
        );
        $st->bindValue(':pending', AdminSchema::STATUS_PENDING);
        $st->bindValue(':day_start', $day0->format('Y-m-d H:i:s'));
        $st->bindValue(':day_end', $day0->modify('+1 day')->format('Y-m-d H:i:s'));
        $st->bindValue(':now1', $now);
        $st->bindValue(':now2', $now);
        $st->execute();
        $r = $st->fetch(PDO::FETCH_ASSOC) ?: [];

        $total  = (int) ($r['seats_total'] ?? 0);
        $filled = (int) ($r['seats_filled'] ?? 0);
        return [
            'moderation'   => (int) ($r['moderation'] ?? 0),
            'today'        => (int) ($r['today'] ?? 0),
            'payments'     => (int) ($r['payments'] ?? 0),
            'seats_total'  => $total,
            'seats_filled' => $filled,
            'fill_pct'     => $total > 0 ? min(100, (int) round($filled / $total * 100)) : 0,
        ];
    }

    /** Everything the Overview page needs, ready to be embedded as JSON. */
    public function overview(): array
    {
        $months = self::lastMonths(8);
        $since  = $months[0] . '-01 00:00:00';
        $zero   = array_fill_keys($months, 0.0);
        $all    = (string) array_key_first(AdminSchema::GOVERNORATES);

        $series = [];
        $byNorm = [];
        foreach (AdminSchema::GOVERNORATES as $label => $dbValue) {
            $series[$label] = ['commission' => $zero, 'tickets' => $zero];
            if ($dbValue !== null) {
                $byNorm[self::norm($dbValue)] = $label;
            }
        }
        $gross = $zero;

        $st = $this->db->prepare(
            "SELECT e.governorate AS gov, DATE_FORMAT(p.paid_at, '%Y-%m') AS ym,
                    COUNT(*) AS tickets,
                    COALESCE(SUM(p.commission_amount), 0) AS commission,
                    COALESCE(SUM(p.ticket_price), 0)      AS gross
               FROM event_payments p
               JOIN events e ON e.id = p.event_id
              WHERE p.payment_status = 'paid' AND p.paid_at >= :since
              GROUP BY e.governorate, ym"
        );
        $st->bindValue(':since', $since);
        $st->execute();
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $ym = (string) $r['ym'];
            if (!isset($zero[$ym])) {
                continue;
            }
            $labels = [$all];
            $n = self::norm((string) ($r['gov'] ?? ''));
            if (isset($byNorm[$n])) {
                $labels[] = $byNorm[$n];
            }
            foreach ($labels as $l) {
                $series[$l]['commission'][$ym] += (float) $r['commission'];
                $series[$l]['tickets'][$ym]    += (float) $r['tickets'];
            }
            $gross[$ym] += (float) $r['gross'];
        }

        $pending = $zero;
        $st = $this->db->prepare(
            "SELECT DATE_FORMAT(created_at, '%Y-%m') AS ym, COUNT(*) AS n
               FROM event_payments
              WHERE payment_status = 'pending' AND created_at >= :since
              GROUP BY ym"
        );
        $st->bindValue(':since', $since);
        $st->execute();
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
            if (isset($pending[(string) $r['ym']])) {
                $pending[(string) $r['ym']] = (float) $r['n'];
            }
        }

        $list = static fn (array $m): array => array_map(static fn ($v): float => round((float) $v, 2), array_values($m));
        foreach ($series as $label => $s) {
            $series[$label] = ['commission' => $list($s['commission']), 'tickets' => $list($s['tickets'])];
        }

        $tickets = $series[$all]['tickets'];
        $comm    = $series[$all]['commission'];
        $grossL  = $list($gross);
        $pendL   = $list($pending);
        $avg     = [];
        foreach ($tickets as $i => $n) {
            $avg[] = $n > 0 ? round($grossL[$i] / $n, 2) : 0.0;
        }

        $badges = self::shellBadges();
        $last   = count($months) - 1;
        $fmt0   = static fn (float $v): string => number_format($v, 0, ',', "\u{202F}");

        $today   = new DateTimeImmutable('today');
        $dim     = (int) $today->format('t');
        $day     = (int) $today->format('j');
        $target  = AdminSchema::MONTHLY_TARGET;
        $cur     = $comm[$last];
        $still   = max(0.0, $target - $cur);
        $daysLeft = $dim - $day + 1;

        return [
            'months'  => $months,
            'filters' => array_keys(AdminSchema::GOVERNORATES),
            'series'  => $series,
            'target'  => $target,
            'gauge'   => [
                'current' => round($cur, 2),
                'target'  => $target,
                'pct'     => $target > 0 ? round($cur / $target * 100, 1) : 0.0,
                'still'   => round($still, 2),
                'perDay'  => $daysLeft > 0 ? round($still / $daysLeft, 2) : 0.0,
                'pace'    => round($cur / $day * $dim, 2),
                'ahead'   => round($cur - $target * $day / $dim, 2),
            ],
            'kpis'    => [
                [
                    'title' => 'Tickets sold', 'icon' => 'trend', 'invert' => false,
                    'display' => $fmt0($tickets[$last]),
                    'delta' => self::delta($tickets[$last], $tickets[$last - 1]), 'spark' => $tickets,
                ],
                [
                    'title' => 'Average ticket', 'icon' => 'dollar', 'invert' => false,
                    'display' => number_format($avg[$last], 2, ',', "\u{202F}") . ' DT',
                    'delta' => self::delta($avg[$last], $avg[$last - 1]), 'spark' => $avg,
                ],
                [
                    'title' => 'Pending payments', 'icon' => 'check', 'invert' => true,
                    'display' => (string) $badges['payments'],
                    'delta' => self::delta($pendL[$last], $pendL[$last - 1]), 'spark' => $pendL,
                ],
            ],
        ];
    }

    /** Month grid + Today panel + This-week bars, for the Calendar page. */
    public function calendarMonth(int $year, int $month): array
    {
        $first     = new DateTimeImmutable(sprintf('%04d-%02d-01 00:00:00', $year, $month));
        $offset    = (int) $first->format('N') - 1;
        $dim       = (int) $first->format('t');
        $gridStart = $first->modify("-{$offset} days");
        $gridEnd   = $gridStart->modify('+' . (int) (ceil(($offset + $dim) / 7) * 7) . ' days');
        $nextMonth = $first->modify('+1 month');

        $byDay = [];
        $monthCount = 0;
        foreach ($this->eventsBetween($gridStart, $gridEnd) as $e) {
            $byDay[$e['day']][] = $e;
            if ($e['day'] >= $first->format('Y-m-d') && $e['day'] < $nextMonth->format('Y-m-d')) {
                $monthCount++;
            }
        }

        $today     = new DateTimeImmutable('today');
        $weekStart = $today->modify('-' . ((int) $today->format('N') - 1) . ' days');
        $week = [];
        foreach ($this->eventsBetween($weekStart, $weekStart->modify('+7 days')) as $e) {
            $key = (string) ($e['cat'] ?? 0);
            $week[$key] = ($week[$key] ?? 0) + 1;
        }

        return [
            'year'        => $year,
            'month'       => $month,
            'kinds'       => $this->kinds(),
            'events'      => $byDay,
            'month_count' => $monthCount,
            'today'       => $this->eventsBetween($today, $today->modify('+1 day')),
            'week'        => $week,
        ];
    }

    /** @return list<array{id:int,name:string,color:string}> */
    private function kinds(): array
    {
        $st = $this->db->prepare(
            'SELECT ec.id, ' . AdminSchema::CATEGORY_NAME . ' AS name FROM event_categories ec ORDER BY ec.id ASC'
        );
        $st->execute();
        $palette = AdminSchema::CATEGORY_PALETTE;
        $out = [];
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $i => $r) {
            $out[] = ['id' => (int) $r['id'], 'name' => (string) $r['name'], 'color' => $palette[$i % count($palette)]];
        }
        return $out;
    }

    /** @return list<array<string,mixed>> events with start in [$a, $b) */
    private function eventsBetween(DateTimeImmutable $a, DateTimeImmutable $b): array
    {
        $st = $this->db->prepare(
            'SELECT e.id, ' . AdminSchema::EVENT_TITLE . ' AS title, ' . AdminSchema::EVENT_CATEGORY_ID . ' AS cat,
                    ' . AdminSchema::EVENT_STATUS . ' AS status, e.governorate, e.start_datetime
               FROM events e
              WHERE e.start_datetime >= :a AND e.start_datetime < :b
              ORDER BY e.start_datetime ASC, e.id ASC'
        );
        $st->bindValue(':a', $a->format('Y-m-d H:i:s'));
        $st->bindValue(':b', $b->format('Y-m-d H:i:s'));
        $st->execute();

        $out = [];
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $dt = (string) $r['start_datetime'];
            $out[] = [
                'id'     => (int) $r['id'],
                'title'  => (string) $r['title'],
                'day'    => substr($dt, 0, 10),
                'time'   => substr($dt, 11, 5),
                'cat'    => $r['cat'] === null ? null : (int) $r['cat'],
                'status' => (string) $r['status'],
                'gov'    => (string) ($r['governorate'] ?? ''),
            ];
        }
        return $out;
    }

    /** @return list<string> 'YYYY-MM', oldest first, ending with the current month */
    private static function lastMonths(int $n): array
    {
        $first = new DateTimeImmutable('first day of this month 00:00:00');
        $out = [];
        for ($i = $n - 1; $i >= 0; $i--) {
            $out[] = $first->modify("-{$i} months")->format('Y-m');
        }
        return $out;
    }

    private static function norm(string $s): string
    {
        return strtr(mb_strtolower(trim($s), 'UTF-8'), ['é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e']);
    }

    private static function delta(float $cur, float $prev): ?float
    {
        return $prev > 0.0 ? round(($cur - $prev) / $prev * 100, 1) : null;
    }
}
