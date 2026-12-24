<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Token Bearer untuk aplikasi mobile (satu baris per perangkat yang login). */
return new class extends Migration {
    public function up(): void {
        Schema::create('api_tokens', function (Blueprint $t) {
            $t->id(); $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('name')->nullable(); $t->string('token', 64)->unique(); // sha256 dari token asli
            $t->timestamp('last_used_at')->nullable(); $t->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('api_tokens'); }
};
