<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('activities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('type', 20)->default('task');
            $table->string('subject');
            $table->text('description')->nullable();
            $table->string('activityable_type', 40)->nullable();
            $table->unsignedBigInteger('activityable_id')->nullable();
            $table->timestamp('due_at')->nullable();
            $table->timestamp('start_at')->nullable();
            $table->timestamp('end_at')->nullable();
            $table->unsignedInteger('duration_minutes')->nullable();
            $table->string('priority', 10)->default('normal');
            $table->string('status', 20)->default('pending');
            $table->string('outcome')->nullable();
            $table->unsignedBigInteger('owner_id')->nullable()->index();
            $table->unsignedBigInteger('team_id')->nullable()->index();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedInteger('remind_minutes_before')->nullable();
            $table->timestamp('remind_at')->nullable();
            $table->timestamp('reminder_sent_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['tenant_id', 'owner_id', 'due_at']);
            $table->index(['tenant_id', 'activityable_type', 'activityable_id'], 'activities_record_index');
            $table->index(['tenant_id', 'type', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activities');
    }
};
