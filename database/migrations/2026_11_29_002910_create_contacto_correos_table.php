<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::hasTable('contacto_correos')) {
            Schema::table('contacto_correos', function (Blueprint $table) {
                if (! Schema::hasColumn('contacto_correos', 'created_at')) {
                    $table->timestamp('created_at')->nullable();
                }

                if (! Schema::hasColumn('contacto_correos', 'updated_at')) {
                    $table->timestamp('updated_at')->nullable();
                }

                $table->string('correo', 255)->change();
            });

            return;
        }

        Schema::create('contacto_correos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('contacto_id')->constrained('contactos')->cascadeOnDelete();
            $table->string('correo');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('contactos', 'creado_en')) {
            return;
        }

        Schema::dropIfExists('contacto_correos');
    }
};
