<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mikrotik_routers', function (Blueprint $table) {
            $table->id();
            $table->string('code', 32)->unique();
            $table->string('name', 120);
            $table->string('model', 120)->nullable();
            $table->string('host', 120);
            $table->unsignedSmallInteger('api_port')->default(8728);
            $table->string('username', 120);
            $table->text('password_encrypted');
            $table->string('ros_version', 64)->nullable();
            $table->string('location', 160)->nullable();
            $table->string('status', 24)->default('Terhubung')->index();
            $table->unsignedInteger('ppp_users_count')->default(0);
            $table->unsignedInteger('active_sessions_count')->default(0);
            $table->unsignedTinyInteger('cpu_load')->default(0);
            $table->unsignedTinyInteger('memory_usage')->default(0);
            $table->string('temperature', 24)->nullable();
            $table->string('uptime_text', 64)->nullable();
            $table->unsignedInteger('rx_mbps')->default(0);
            $table->unsignedInteger('tx_mbps')->default(0);
            $table->timestamp('last_synced_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('mikrotik_ppp_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('mikrotik_router_id')->nullable()->constrained('mikrotik_routers')->nullOnDelete();
            $table->string('code', 32)->nullable()->unique();
            $table->string('name', 120)->index();
            $table->string('local_address', 64)->nullable();
            $table->string('remote_address', 120)->nullable();
            $table->string('rate_limit', 64)->nullable();
            $table->boolean('is_isolir_profile')->default(false)->index();
            $table->string('address_list', 120)->nullable();
            $table->string('redirect_url', 255)->nullable();
            $table->string('status', 24)->default('Aktif')->index();
            $table->timestamps();

            $table->unique(['mikrotik_router_id', 'name']);
        });

        Schema::create('packages', function (Blueprint $table) {
            $table->id();
            $table->string('code', 32)->unique();
            $table->string('name', 120);
            $table->unsignedInteger('download_mbps');
            $table->unsignedInteger('upload_mbps');
            $table->unsignedBigInteger('price');
            $table->string('mikrotik_profile_name', 120)->nullable()->index();
            $table->text('description')->nullable();
            $table->string('status', 24)->default('Aktif')->index();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('network_devices', function (Blueprint $table) {
            $table->id();
            $table->string('code', 32)->unique();
            $table->foreignId('mikrotik_router_id')->nullable()->constrained('mikrotik_routers')->nullOnDelete();
            $table->string('name', 120);
            $table->string('type', 32)->index();
            $table->string('ip_address', 45)->index();
            $table->string('location', 160)->nullable();
            $table->string('status', 24)->default('Online')->index();
            $table->timestamp('last_seen_at')->nullable();
            $table->string('uptime_text', 64)->nullable();
            $table->unsignedTinyInteger('cpu_load')->default(0);
            $table->unsignedTinyInteger('memory_usage')->default(0);
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('network_devices');
        Schema::dropIfExists('packages');
        Schema::dropIfExists('mikrotik_ppp_profiles');
        Schema::dropIfExists('mikrotik_routers');
    }
};
