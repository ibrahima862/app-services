<?php
// Valeurs provisoires : à remplacer par la grille par zone et les règles de l'administration.
return [
    'delivery_fee' => (int) env('DELIVERY_FEE', 1000),
    'commission_rate' => (int) env('COMMISSION_RATE', 10),
];
