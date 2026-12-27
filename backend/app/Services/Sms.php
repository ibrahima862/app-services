<?php
namespace App\Services;

interface Sms
{
    public function send(string $phone, string $message): void;
}
