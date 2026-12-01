<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('admin_access_requests', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120);
            $table->string('email', 255)->index();
            $table->text('reason')->nullable();
            $table->string('status', 20)->default('pending')->index();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('verification_token_hash', 64)->nullable()->unique();
            $table->timestamp('verification_expires_at')->nullable();
            $table->timestamp('admin_notified_at')->nullable();
            $table->timestamp('receipt_email_sent_at')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('decision_note')->nullable();
            $table->string('setup_token_hash', 64)->nullable()->unique();
            $table->timestamp('setup_expires_at')->nullable();
            $table->timestamp('account_activated_at')->nullable();
            $table->timestamp('decision_email_sent_at')->nullable();
            $table->timestamps();

            $table->index(['email', 'status']);
            $table->index(['status', 'email_verified_at', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('admin_access_requests');
    }
};
