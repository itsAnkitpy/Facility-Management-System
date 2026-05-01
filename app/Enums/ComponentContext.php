<?php

namespace App\Enums;

/**
 * Typed context for shared Kiosk/Dashboard Livewire components.
 *
 * Passed via route defaults and received as a mount() parameter.
 * Used to determine layout, routing, and session behavior.
 *
 * NOT used for authorization — middleware handles access control.
 */
enum ComponentContext: string
{
    case Kiosk = 'kiosk';
    case Dashboard = 'dashboard';
}
