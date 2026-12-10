<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('favorites', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('property_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->primary(['user_id', 'property_id']);
        });

        Schema::create('property_comparisons', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('property_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->primary(['user_id', 'property_id']);
        });

        Schema::create('viewing_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('property_id')->constrained()->cascadeOnDelete();
            $table->dateTime('requested_for')->nullable();
            $table->string('status')->default('pending')->index();
            $table->text('message')->nullable();
            $table->timestamps();
        });

        Schema::create('property_inquiries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('property_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('agent_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name');
            $table->string('email');
            $table->string('phone', 40)->nullable();
            $table->text('message');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });

        Schema::create('portfolios', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name')->default('My portfolio');
            $table->timestamps();
            $table->index('user_id');
        });

        Schema::create('portfolio_properties', function (Blueprint $table) {
            $table->id();
            $table->foreignId('portfolio_id')->constrained()->cascadeOnDelete();
            $table->foreignId('property_id')->constrained()->cascadeOnDelete();
            $table->decimal('purchase_price', 14, 2);
            $table->decimal('current_value', 14, 2);
            $table->decimal('monthly_rent', 12, 2)->default(0);
            $table->decimal('annual_expenses', 12, 2)->default(0);
            $table->timestamps();
            $table->unique(['portfolio_id', 'property_id']);
        });

        Schema::create('recently_viewed_properties', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('property_id')->constrained()->cascadeOnDelete();
            $table->timestamp('viewed_at')->index();
            $table->unique(['user_id', 'property_id']);
        });

        Schema::create('saved_deals', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('deal_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->primary(['user_id', 'deal_id']);
        });

        Schema::create('newsletters', function (Blueprint $table) {
            $table->id();
            $table->string('email')->unique();
            $table->timestamp('subscribed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('newsletters');
        Schema::dropIfExists('saved_deals');
        Schema::dropIfExists('recently_viewed_properties');
        Schema::dropIfExists('portfolio_properties');
        Schema::dropIfExists('portfolios');
        Schema::dropIfExists('property_inquiries');
        Schema::dropIfExists('viewing_requests');
        Schema::dropIfExists('property_comparisons');
        Schema::dropIfExists('favorites');
    }
};
