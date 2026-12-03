<?php

namespace App\Services;

use App\Mail\AdminAccessRequestReviewMail;
use App\Models\User;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\Mail;
use RuntimeException;

class AdminAccessMailer
{
    public function send(string $email, Mailable $mail): void
    {
        $this->ensureDeliveryIsConfigured();

        Mail::to($email)->send($mail);
    }

    public function notifyAdmins(AdminAccessRequestReviewMail $mail): void
    {
        $this->ensureDeliveryIsConfigured();

        $superAdminEmail = strtolower(trim((string) config('access.super_admin_email')));
        $superAdmin = User::query()
            ->where('is_admin', true)
            ->whereRaw('LOWER(email) = ?', [$superAdminEmail])
            ->first();

        if (! $superAdmin) {
            throw new RuntimeException('The configured super administrator account was not found.');
        }

        Mail::to($superAdmin->email)->send($mail);
    }

    private function ensureDeliveryIsConfigured(): void
    {
        if ($this->mailerMayLog((string) config('mail.default'))) {
            throw new RuntimeException('A delivery-capable mail transport is required for admin access emails.');
        }
    }

    private function mailerMayLog(string $name, array $seen = []): bool
    {
        if (in_array($name, ['log', 'array'], true) || in_array($name, $seen, true)) {
            return true;
        }

        $config = config("mail.mailers.$name", []);
        if (in_array($config['transport'] ?? null, ['log', 'array'], true)) {
            return true;
        }

        $seen[] = $name;
        foreach ($config['mailers'] ?? [] as $child) {
            if ($this->mailerMayLog((string) $child, $seen)) {
                return true;
            }
        }

        return false;
    }
}
