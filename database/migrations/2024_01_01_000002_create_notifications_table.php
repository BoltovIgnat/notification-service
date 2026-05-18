<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('bulk_request_id')->constrained('bulk_requests')->cascadeOnDelete();
            $table->string('subscriber_id', 128)->index();
            $table->string('channel', 16);
            $table->text('message');
            $table->string('priority', 16);
            $table->string('status', 16)->default('queued')->index();
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->text('error_message')->nullable();
            $table->string('provider_reference')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamps();

            $table->unique(['bulk_request_id', 'subscriber_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifications');
    }
};
