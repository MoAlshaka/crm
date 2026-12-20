<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contacts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('company_id')->nullable()->constrained('companies')->nullOnDelete();
            $table->string('first_name');
            $table->string('last_name')->nullable();
            $table->string('job_title')->nullable();
            $table->string('email')->nullable();
            $table->string('phone', 40)->nullable();
            $table->string('mobile', 40)->nullable();
            $table->string('whatsapp', 40)->nullable();
            $table->string('linkedin')->nullable();
            $table->string('address')->nullable();
            $table->string('city')->nullable();
            $table->string('country', 60)->nullable();
            $table->date('birthdate')->nullable();
            $table->string('source', 40)->nullable();
            $table->string('status', 20)->default('active');
            $table->unsignedBigInteger('owner_id')->nullable()->index();
            $table->unsignedBigInteger('team_id')->nullable()->index();
            $table->text('notes')->nullable();
            $table->json('tags')->nullable();
            $table->boolean('do_not_email')->default(false);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['tenant_id', 'email']);
            $table->index(['tenant_id', 'phone']);
            $table->index(['tenant_id', 'last_name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contacts');
    }
};
