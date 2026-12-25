<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::create('hosting_subscriptions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('billing_wallet_id')->unique()->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('price_minor');
            $table->unsignedTinyInteger('billing_day');
            $table->timestamp('paid_until');
            $table->boolean('auto_renews')->default(true);
            $table->timestamps();

            $table->index(['auto_renews', 'paid_until']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hosting_subscriptions');
    }
};
