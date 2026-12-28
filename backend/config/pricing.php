<?php
// Valeurs provisoires : à remplacer par la grille par zone et les règles de l'administration.
return [
    'delivery_fee' => (int) env('DELIVERY_FEE', 1000),
    'commission_rate' => (int) env('COMMISSION_RATE', 10),
    'debt_cap' => (int) env('DEBT_CAP', 10000),
    'expire_minutes' => (int) env('ORDER_EXPIRE_MINUTES', 720),
];
