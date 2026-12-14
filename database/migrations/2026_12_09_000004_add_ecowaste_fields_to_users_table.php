<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('users')) {
            Schema::create('users', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('email')->unique();
                $table->string('password');
                $table->string('phone', 20)->nullable()->unique();
                $table->enum('role', ['customer', 'driver', 'admin_hub', 'superadmin'])->default('customer');
                $table->string('avatar')->nullable();
                $table->integer('points_balance')->default(0);
                $table->boolean('is_verified')->default(false);
                $table->timestamp('email_verified_at')->nullable();
                $table->text('two_factor_secret')->nullable();
                $table->text('two_factor_recovery_codes')->nullable();
                $table->timestamp('two_factor_confirmed_at')->nullable();
                $table->unsignedBigInteger('current_team_id')->nullable();
                $table->rememberToken();
                $table->timestamps();

                $table->index('role');
            });

            return;
        }

        $columns = Schema::getColumnListing('users');

        Schema::table('users', function (Blueprint $table) use ($columns) {
            if (! in_array('phone', $columns, true)) {
                $table->string('phone', 20)->nullable()->unique();
            }

            if (! in_array('role', $columns, true)) {
                $table->enum('role', ['customer', 'driver', 'admin_hub', 'superadmin'])->default('customer')->index();
            }

            if (! in_array('avatar', $columns, true)) {
                $table->string('avatar')->nullable();
            }

            if (! in_array('points_balance', $columns, true)) {
                $table->integer('points_balance')->default(0);
            }

            if (! in_array('is_verified', $columns, true)) {
                $table->boolean('is_verified')->default(false);
            }

            if (! in_array('two_factor_secret', $columns, true)) {
                $table->text('two_factor_secret')->nullable();
            }

            if (! in_array('two_factor_recovery_codes', $columns, true)) {
                $table->text('two_factor_recovery_codes')->nullable();
            }

            if (! in_array('two_factor_confirmed_at', $columns, true)) {
                $table->timestamp('two_factor_confirmed_at')->nullable();
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('users')) {
            return;
        }

        $columns = array_intersect(
            ['phone', 'role', 'avatar', 'points_balance', 'is_verified', 'two_factor_secret', 'two_factor_recovery_codes', 'two_factor_confirmed_at'],
            Schema::getColumnListing('users'),
        );

        if ($columns !== []) {
            Schema::table('users', function (Blueprint $table) use ($columns) {
                $table->dropColumn($columns);
            });
        }
    }
};
