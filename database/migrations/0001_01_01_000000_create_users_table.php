<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('users')) {
            $this->adaptOldUsers();
        } else {
            Schema::create('users', function (Blueprint $table) {
                $table->id();
                $table->string('username')->unique();
                $table->string('name');
                $table->string('email')->unique();
                $table->timestamp('email_verified_at')->nullable();
                $table->string('password')->nullable();
                $table->unsignedInteger('branch_id')->nullable();
                $table->boolean('is_active')->default(true);
                $table->rememberToken();
                $table->timestamps();
                $table->foreign('branch_id')->references('id')->on('branches')->nullOnDelete();
            });
        }

        if (! Schema::hasTable('password_reset_tokens')) {
            Schema::create('password_reset_tokens', function (Blueprint $table) {
                $table->string('email')->primary();
                $table->string('token');
                $table->timestamp('created_at')->nullable();
            });
        }

        if (! Schema::hasTable('sessions')) {
            Schema::create('sessions', function (Blueprint $table) {
                $table->string('id')->primary();
                $table->foreignId('user_id')->nullable()->index();
                $table->string('ip_address', 45)->nullable();
                $table->text('user_agent')->nullable();
                $table->longText('payload');
                $table->integer('last_activity')->index();
            });
        }
    }

    public function down(): void
    {
        //
    }

    /**
     * Usuarios del sistema anterior: conservan id, usuario, correo, contraseña y sucursal.
     */
    private function adaptOldUsers(): void
    {
        // Las tablas nuevas (perfil, passkeys) apuntan a users.id como BIGINT.
        Schema::table('users', function (Blueprint $table) {
            $table->bigIncrements('id')->change();
        });

        if (! Schema::hasColumn('users', 'is_active')) {
            Schema::table('users', function (Blueprint $table) {
                $table->boolean('is_active')->default(true)->after('branch_id');
            });
        }

        // El usuario pasa a ser obligatorio y único.
        DB::table('users')->whereNull('username')->orWhere('username', '')->update(['username' => DB::raw('email')]);

        if (! Schema::hasIndex('users', ['username'], 'unique')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('username')->nullable(false)->change();
                $table->unique('username');
            });
        }
    }
};
