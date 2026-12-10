<?php

/*
 * Small presentation helpers shared by the layouts and the views.
 * (No database access and no business logic here.)
 */

require_once __DIR__ . '/../../config/csrf.php';
require_once __DIR__ . '/../../controllers/AccessControl.php';

if (!function_exists('roleLabel')) {
    function roleLabel(?string $role): string
    {
        $labels = [
            'admin'       => 'Admin',
            'farmer'      => 'Farmer',
            'client'      => 'Client',
            'association' => 'Association',
        ];

        return $labels[$role ?? ''] ?? ucfirst((string) $role);
    }
}

if (!function_exists('roleBadgeClass')) {
    /* The stylesheet names the farmer badge "agriculteur"; the DB role is "farmer". */
    function roleBadgeClass(?string $role): string
    {
        $classes = [
            'admin'       => 'badge-role-admin',
            'farmer'      => 'badge-role-agriculteur',
            'client'      => 'badge-role-client',
            'association' => 'badge-role-association',
        ];

        return $classes[$role ?? ''] ?? 'badge-role-client';
    }
}

if (!function_exists('roleBadge')) {
    function roleBadge(?string $role): string
    {
        return '<span class="badge ' . roleBadgeClass($role) . '">' . e(roleLabel($role)) . '</span>';
    }
}

if (!function_exists('formatDate')) {
    function formatDate(?string $raw, bool $withTime = false): string
    {
        if ($raw === null || $raw === '') {
            return '—';
        }

        $timestamp = strtotime($raw);

        if ($timestamp === false) {
            return $raw;
        }

        return date($withTime ? 'd M Y, H:i' : 'd M Y', $timestamp);
    }
}

if (!function_exists('pullFlash')) {
    /*
     * Reads (and consumes) the one-shot message stored in $_SESSION['message']
     * by index.php, and picks an alert style for it.
     */
    function pullFlash(): ?array
    {
        $message = $_SESSION['message'] ?? '';

        if (!is_string($message) || $message === '') {
            return null;
        }

        unset($_SESSION['message']);

        if (stripos($message, 'successfully') !== false) {
            $type = 'success';
        } elseif (stripos($message, 'expired') !== false) {
            $type = 'warning';
        } else {
            $type = 'error';
        }

        return ['message' => $message, 'type' => $type];
    }
}
