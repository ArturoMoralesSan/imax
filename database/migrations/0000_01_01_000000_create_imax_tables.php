<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tablas de operación, con la misma estructura que ya existe en producción.
 *
 * En la base de producción estas tablas YA existen: aquí no se crean ni se
 * modifican. Solo se crean en una instalación nueva o en las pruebas.
 */
return new class extends Migration
{
    public function up(): void
    {
        $this->createIfMissing('branches', function (Blueprint $table) {
            $table->increments('id');
            $table->string('name');
            $table->string('key_name')->unique();
            $table->timestamps();
            $table->integer('ending')->nullable();
        });

        foreach (['payments', 'studies', 'type_expenses'] as $catalog) {
            $this->createIfMissing($catalog, function (Blueprint $table) {
                $table->increments('id');
                $table->string('name');
                $table->string('key_name')->unique();
                $table->timestamps();
            });
        }

        $this->createIfMissing('doctors', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('last_name');
            $table->text('address')->nullable();
            $table->string('cp')->nullable();
            $table->string('email');
            $table->string('tel')->nullable();
            $table->integer('branch_id')->nullable();
            $table->timestamps();
        });

        $this->createIfMissing('services', function (Blueprint $table) {
            $table->increments('id');
            $table->string('folio')->nullable();
            $table->integer('last_rx')->nullable();
            $table->unsignedInteger('branch_id');
            $table->string('print', 50)->default('');
            $table->integer('week')->nullable();
            $table->string('month')->nullable();
            $table->year('year')->nullable();
            $table->unsignedInteger('payment_id')->nullable();
            $table->integer('no_rx')->nullable();
            $table->date('date')->nullable();
            $table->string('patient')->nullable();
            $table->unsignedBigInteger('doctor_id')->nullable();
            $table->boolean('delete_requested')->default(false);
            $table->boolean('delete_approved')->default(false);
            $table->timestamps();
            $table->foreign('branch_id')->references('id')->on('branches')->cascadeOnDelete();
            $table->foreign('payment_id')->references('id')->on('payments')->cascadeOnDelete();
            $table->foreign('doctor_id')->references('id')->on('doctors')->nullOnDelete();
        });

        $this->createIfMissing('service_study', function (Blueprint $table) {
            $table->unsignedInteger('service_id');
            $table->unsignedInteger('study_id');
            $table->foreign('service_id')->references('id')->on('services')->cascadeOnDelete();
            $table->foreign('study_id')->references('id')->on('studies')->cascadeOnDelete();
        });

        $this->createIfMissing('payment_service', function (Blueprint $table) {
            $table->unsignedInteger('payment_id');
            $table->unsignedInteger('service_id');
            $table->double('cost');
            $table->primary(['payment_id', 'service_id']);
            $table->foreign('payment_id')->references('id')->on('payments')->cascadeOnDelete();
            $table->foreign('service_id')->references('id')->on('services')->cascadeOnDelete();
        });

        $this->createIfMissing('expenses', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('type_expense_id');
            $table->unsignedInteger('branch_id');
            $table->string('person_name');
            $table->double('amount');
            $table->year('year');
            $table->integer('week');
            $table->string('month');
            $table->date('date');
            $table->boolean('delete_requested')->default(false);
            $table->boolean('delete_approved')->default(false);
            $table->timestamps();
            $table->foreign('branch_id')->references('id')->on('branches')->cascadeOnDelete();
            $table->foreign('type_expense_id')->references('id')->on('type_expenses')->cascadeOnDelete();
        });

        $this->createIfMissing('races', function (Blueprint $table) {
            $table->integer('id', true);
            $table->string('name')->nullable();
            $table->string('slug')->nullable();
            $table->timestamps();
        });

        $this->createIfMissing('race_registrations', function (Blueprint $table) {
            $table->integer('id', true);
            $table->integer('race_id')->nullable()->index('race_id');
            foreach (['name', 'folio', 'age', 'sex', 'size', 'cellphone', 'type'] as $column) {
                $table->string($column)->nullable();
            }
            $table->decimal('cost', 10, 0);
            $table->integer('branch_id');
            $table->timestamps();
        });

        $this->createIfMissing('delete_histories', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('record_id');
            $table->string('name');
            $table->string('branch');
            $table->string('type');
            $table->string('value');
            $table->text('reason')->nullable();
            $table->enum('status', ['pendiente', 'aprobado', 'cancelado'])->default('pendiente');
            $table->string('deleted_by');
            $table->timestamps();
        });

        $this->createIfMissing('daily_closures', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('branch_id');
            $table->date('date');
            foreach (['cash_total', 'card_total', 'transfer_total', 'expenses', 'total', 'total_delivery'] as $column) {
                $table->decimal($column, 15, 6)->default(0);
            }
            $table->timestamp('closed_at');
            $table->timestamps();
            $table->unique(['branch_id', 'date']);
            $table->foreign('branch_id')->references('id')->on('branches')->cascadeOnDelete();
        });

        $this->createIfMissing('giveaways', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->text('description')->nullable();
            $table->dateTime('starts_at')->nullable();
            $table->dateTime('ends_at')->nullable();
            $table->boolean('active')->default(false);
            $table->timestamps();
        });

        $this->createIfMissing('questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('giveaway_id')->constrained()->cascadeOnDelete()->cascadeOnUpdate();
            $table->text('question');
            $table->enum('type', ['boolean', 'multiple'])->default('multiple');
            foreach (['a', 'b', 'c', 'd'] as $option) {
                $table->string("option_{$option}", 500)->nullable();
            }
            $table->char('correct_option', 1)->nullable();
            $table->boolean('show_user')->nullable()->default(false);
            $table->timestamps();
            $table->integer('order')->nullable();
        });

        $this->createIfMissing('participants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('giveaway_id')->constrained()->cascadeOnDelete()->cascadeOnUpdate();
            $table->string('name')->nullable();
            $table->string('instagram');
            $table->string('folio', 50)->unique('unique_folio');
            $table->enum('status', ['started', 'completed', 'validated', 'delivered'])->default('started');
            $table->enum('prize_type', ['Consolación', 'Premio principal', 'Sin premio'])->default('Sin premio');
            $table->boolean('prize_delivered')->default(false);
            $table->timestamps();
            $table->unique(['giveaway_id', 'instagram'], 'unique_giveaway_instagram');
        });

        $this->createIfMissing('responses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('participant_id')->constrained()->cascadeOnDelete()->cascadeOnUpdate();
            $table->foreignId('question_id')->constrained()->cascadeOnDelete()->cascadeOnUpdate();
            $table->string('answer', 500)->nullable();
            $table->boolean('is_correct')->default(false);
            $table->boolean('verified')->default(false);
            $table->unsignedBigInteger('verified_by')->nullable();
            $table->dateTime('verified_at')->nullable();
            $table->timestamps();
            $table->unique(['participant_id', 'question_id'], 'unique_participant_question');
        });
    }

    /**
     * A propósito no elimina nada: son los datos de operación.
     */
    public function down(): void
    {
        //
    }

    private function createIfMissing(string $table, Closure $definition): void
    {
        if (! Schema::hasTable($table)) {
            Schema::create($table, $definition);
        }
    }
};
