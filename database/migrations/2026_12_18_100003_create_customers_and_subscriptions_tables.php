<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->unique()->constrained('users')->nullOnDelete();
            $table->string('code', 32)->unique();
            $table->string('name', 150)->index();
            $table->string('phone', 32)->index();
            $table->string('email', 150)->nullable();
            $table->string('nik', 32)->nullable();
            $table->string('type', 24)->default('Individu')->index();
            $table->text('address');
            $table->text('install_address')->nullable();
            $table->string('coordinates', 80)->nullable();
            $table->string('fat_code', 64)->nullable()->index();
            $table->string('status', 24)->default('Aktif')->index();
            $table->date('joined_at')->nullable()->index();
            $table->string('legacy_ref', 64)->nullable()->index();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('subscriptions', function (Blueprint $table) {
            $table->id();
            $table->string('code', 32)->unique();
            $table->foreignId('customer_id')->constrained('customers')->restrictOnDelete();
            $table->foreignId('package_id')->constrained('packages')->restrictOnDelete();
            $table->foreignId('mikrotik_router_id')->nullable()->constrained('mikrotik_routers')->nullOnDelete();
            $table->string('location_label', 180)->nullable();
            $table->string('pppoe_username', 120)->unique();
            $table->text('pppoe_password_encrypted')->nullable();
            $table->string('caller_id', 64)->nullable();
            $table->unsignedBigInteger('price');
            $table->unsignedTinyInteger('billing_day')->default(1);
            $table->date('start_date')->index();
            $table->date('end_date')->nullable()->index();
            $table->string('status', 24)->default('Aktif')->index();
            $table->boolean('secret_disabled')->default(false)->index();
            $table->timestamp('suspended_at')->nullable();
            $table->timestamp('terminated_at')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('subscription_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subscription_id')->constrained('subscriptions')->cascadeOnDelete();
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('change_type', 32)->index();
            $table->foreignId('old_package_id')->nullable()->constrained('packages')->nullOnDelete();
            $table->foreignId('new_package_id')->nullable()->constrained('packages')->nullOnDelete();
            $table->foreignId('old_router_id')->nullable()->constrained('mikrotik_routers')->nullOnDelete();
            $table->foreignId('new_router_id')->nullable()->constrained('mikrotik_routers')->nullOnDelete();
            $table->unsignedBigInteger('old_price')->nullable();
            $table->unsignedBigInteger('new_price')->nullable();
            $table->string('old_status', 24)->nullable();
            $table->string('new_status', 24)->nullable();
            $table->text('reason')->nullable();
            $table->timestamp('effective_at')->nullable();
            $table->timestamps();
        });

        Schema::create('mikrotik_action_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mikrotik_router_id')->nullable()->constrained('mikrotik_routers')->nullOnDelete();
            $table->foreignId('subscription_id')->nullable()->constrained('subscriptions')->nullOnDelete();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 40)->index();
            $table->string('target_username', 120)->nullable()->index();
            $table->string('status', 24)->index();
            $table->json('request_payload')->nullable();
            $table->text('response_message')->nullable();
            $table->timestamp('executed_at')->nullable()->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mikrotik_action_logs');
        Schema::dropIfExists('subscription_histories');
        Schema::dropIfExists('subscriptions');
        Schema::dropIfExists('customers');
    }
};
