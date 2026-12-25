<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::create('billing_entries', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('billing_wallet_id')->constrained()->cascadeOnDelete();
            $table->string('type', 32);
            $table->bigInteger('amount_minor');
            $table->string('reference', 36);
            $table->timestamps();

            $table->unique(['billing_wallet_id', 'type', 'reference']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('billing_entries');
    }
};
