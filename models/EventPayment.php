<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/AdminSchema.php';

final class EventPayment
{
    public const STATUSES = ['paid', 'pending', 'refunded'];

    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::getConnexion();
    }

    /** @return array<string, array{n:int, commission:float, gross:float}> */
    public function totalsByStatus(): array
    {
        $out = [];
        foreach (self::STATUSES as $s) {
            $out[$s] = ['n' => 0, 'commission' => 0.0, 'gross' => 0.0];
        }
        $st = $this->db->prepare(
            'SELECT payment_status, COUNT(*) AS n,
                    COALESCE(SUM(commission_amount), 0) AS commission,
                    COALESCE(SUM(ticket_price), 0)      AS gross
               FROM event_payments
              GROUP BY payment_status'
        );
        $st->execute();
        foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $out[(string) $r['payment_status']] = [
                'n'          => (int) $r['n'],
                'commission' => (float) $r['commission'],
                'gross'      => (float) $r['gross'],
            ];
        }
        return $out;
    }

    /** @return array{rows:list<array<string,mixed>>, total:int, page:int, pages:int} */
    public function paginate(string $status, int $page, int $perPage = 15): array
    {
        $where  = '';
        $params = [];
        if (in_array($status, self::STATUSES, true)) {
            $where            = 'WHERE p.payment_status = :status';
            $params[':status'] = $status;
        }

        $count = $this->db->prepare('SELECT COUNT(*) FROM event_payments p ' . $where);
        $count->execute($params);
        $total = (int) $count->fetchColumn();

        $pages  = max(1, (int) ceil($total / $perPage));
        $page   = min(max(1, $page), $pages);
        $offset = ($page - 1) * $perPage;

        $sql = 'SELECT p.id, p.ticket_price, p.commission_rate, p.commission_amount, p.organizer_net,
                       p.payment_status, p.paid_at, p.created_at, e.governorate,
                       ' . AdminSchema::EVENT_TITLE . ' AS event_title,
                       ' . AdminSchema::USER_NAME . '   AS buyer_name,
                       ' . AdminSchema::USER_EMAIL . '  AS buyer_email
                  FROM event_payments p
                  JOIN events e ON e.id = p.event_id
                  JOIN users  u ON u.id = p.user_id
                  ' . $where . '
              ORDER BY COALESCE(p.paid_at, p.created_at) DESC, p.id DESC
                 LIMIT :lim OFFSET :off';

        $st = $this->db->prepare($sql);
        foreach ($params as $k => $v) {
            $st->bindValue($k, $v);
        }
        $st->bindValue(':lim', $perPage, PDO::PARAM_INT);
        $st->bindValue(':off', $offset, PDO::PARAM_INT);
        $st->execute();

        return ['rows' => $st->fetchAll(PDO::FETCH_ASSOC), 'total' => $total, 'page' => $page, 'pages' => $pages];
    }

    /** Only a pending payment can become paid. Returns false if it was already processed. */
    public function markPaid(int $id): bool
    {
        $st = $this->db->prepare(
            "UPDATE event_payments
                SET payment_status = 'paid', paid_at = :now
              WHERE id = :id AND payment_status = 'pending'"
        );
        $st->bindValue(':now', (new DateTimeImmutable('now'))->format('Y-m-d H:i:s'));
        $st->bindValue(':id', $id, PDO::PARAM_INT);
        $st->execute();
        return $st->rowCount() === 1;
    }

    /** One pending payment per paid-event participation. */
    public function createPendingForParticipation(int $participationId): bool
    {
        $st = $this->db->prepare(
            "INSERT INTO event_payments
               (participation_id, event_id, user_id, ticket_price, commission_rate,
                commission_amount, organizer_net, payment_status)
             SELECT ep.id, e.id, ep.user_id, e.price, e.commission_rate,
                    ROUND(e.price * e.commission_rate / 100, 2),
                    ROUND(e.price - ROUND(e.price * e.commission_rate / 100, 2), 2),
                    'pending'
               FROM event_participations ep
               JOIN events e ON e.id = ep.event_id
              WHERE ep.id = :pid AND ep.status = 'registered' AND e.is_free = 0 AND e.price > 0
                AND NOT EXISTS (SELECT 1 FROM event_payments x WHERE x.participation_id = ep.id)"
        );
        $st->bindValue(':pid', $participationId, PDO::PARAM_INT);
        $st->execute();
        return $st->rowCount() === 1;
    }
}
