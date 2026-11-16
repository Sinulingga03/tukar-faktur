<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('national_holidays', function (Blueprint $table) {
            $table->id();
            $table->date('date')->unique();
            $table->string('name');
            $table->string('type')->default('national'); // national, religious, joint_leave
            $table->boolean('is_joint_leave')->default(false);
            $table->year('year');
            $table->text('description')->nullable();
            $table->timestamps();

            $table->index(['year', 'type']);
            $table->index('date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('national_holidays');
    }
};