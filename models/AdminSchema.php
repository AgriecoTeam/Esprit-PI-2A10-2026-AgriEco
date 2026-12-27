<?php
declare(strict_types=1);

final class AdminSchema
{
    public const USER_NAME         = 'u.username';
    public const USER_EMAIL        = 'u.email';
    public const EVENT_TITLE       = 'e.title';
    public const EVENT_CATEGORY_ID = 'e.category_id';
    public const EVENT_STATUS      = 'e.status';
    public const CATEGORY_NAME     = 'ec.name';
    public const STATUS_PENDING    = 'pending';

    /** Monthly commission goal (TND) shown on the gauge. */
    public const MONTHLY_TARGET = 120.00;

    /** Chip label => value stored in events.governorate (null = no filter). */
    public const GOVERNORATES = [
        'All Tunisia' => null,
        'Tunis'       => 'Tunis',
        'Nabeul'      => 'Nabeul',
        'Sousse'      => 'Sousse',
        'Béja'        => 'Béja',
        'Bizerte'     => 'Bizerte',
        'Zaghouan'    => 'Zaghouan',
    ];

    /** Colours assigned to the 8 event categories, in id order. */
    public const CATEGORY_PALETTE = ['#52b788', '#f0c27a', '#e76f51', '#6cb2eb', '#b794f4', '#f28cb1', '#a3b83c', '#4fd1c5'];
}
