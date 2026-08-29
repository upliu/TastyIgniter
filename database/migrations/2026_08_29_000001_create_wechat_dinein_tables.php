<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wechat_locations', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('telephone')->nullable();
            $table->string('address');
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->boolean('is_open')->default(true);
            $table->boolean('dinein_enabled')->default(true);
            $table->boolean('delivery_enabled')->default(true);
            $table->boolean('collection_enabled')->default(true);
            $table->decimal('min_delivery_amount', 10, 2)->default(20);
            $table->decimal('delivery_fee', 10, 2)->default(6);
            $table->unsignedInteger('delivery_radius_km')->default(5);
            $table->unsignedInteger('collection_lead_minutes')->default(20);
            $table->timestamps();
        });

        Schema::create('wechat_dining_tables', function (Blueprint $table) {
            $table->id();
            $table->foreignId('location_id')->constrained('wechat_locations')->cascadeOnDelete();
            $table->string('name');
            $table->unsignedTinyInteger('min_capacity')->default(1);
            $table->unsignedTinyInteger('max_capacity')->default(8);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('wechat_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug');
            $table->unsignedInteger('priority')->default(0);
            $table->boolean('status')->default(true);
            $table->timestamps();
        });

        Schema::create('wechat_menus', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained('wechat_categories')->cascadeOnDelete();
            $table->string('name');
            $table->text('description')->nullable();
            $table->decimal('price', 10, 2);
            $table->string('image')->nullable();
            $table->string('emoji', 8)->nullable();
            $table->boolean('status')->default(true);
            $table->boolean('has_options')->default(false);
            $table->unsignedInteger('priority')->default(0);
            $table->unsignedInteger('stock_qty')->nullable();
            $table->timestamps();
        });

        Schema::create('wechat_menu_options', function (Blueprint $table) {
            $table->id();
            $table->foreignId('menu_id')->constrained('wechat_menus')->cascadeOnDelete();
            $table->string('name');
            $table->string('display_type')->default('radio');
            $table->boolean('is_required')->default(false);
            $table->json('values');
            $table->timestamps();
        });

        Schema::create('wechat_customers', function (Blueprint $table) {
            $table->id();
            $table->string('openid')->unique();
            $table->string('nickname')->nullable();
            $table->string('token', 80)->unique();
            $table->timestamp('token_expires_at')->nullable();
            $table->timestamps();
        });

        Schema::create('wechat_dinein_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('location_id')->constrained('wechat_locations')->cascadeOnDelete();
            $table->foreignId('table_id')->constrained('wechat_dining_tables')->cascadeOnDelete();
            $table->foreignId('wechat_customer_id')->nullable()->constrained('wechat_customers')->nullOnDelete();
            $table->unsignedTinyInteger('guest_count')->default(2);
            $table->string('status')->default('open');
            $table->timestamps();
        });

        Schema::create('wechat_addresses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('wechat_customer_id')->constrained('wechat_customers')->cascadeOnDelete();
            $table->string('contact_name');
            $table->string('telephone');
            $table->string('address');
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->boolean('is_default')->default(false);
            $table->timestamps();
        });

        Schema::create('wechat_orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_number')->unique();
            $table->foreignId('wechat_customer_id')->constrained('wechat_customers')->cascadeOnDelete();
            $table->foreignId('location_id')->constrained('wechat_locations');
            $table->string('order_type');
            $table->foreignId('table_id')->nullable()->constrained('wechat_dining_tables')->nullOnDelete();
            $table->foreignId('dinein_session_id')->nullable()->constrained('wechat_dinein_sessions')->nullOnDelete();
            $table->unsignedTinyInteger('guest_count')->nullable();
            $table->foreignId('address_id')->nullable()->constrained('wechat_addresses')->nullOnDelete();
            $table->string('address_snapshot')->nullable();
            $table->string('telephone')->nullable();
            $table->timestamp('pickup_at')->nullable();
            $table->text('comment')->nullable();
            $table->decimal('items_total', 10, 2)->default(0);
            $table->decimal('delivery_fee', 10, 2)->default(0);
            $table->unsignedInteger('points_used')->default(0);
            $table->decimal('points_discount', 10, 2)->default(0);
            $table->decimal('payable', 10, 2)->default(0);
            $table->unsignedInteger('points_earned')->default(0);
            $table->string('status')->default('pending_payment');
            $table->string('payment')->default('wechat');
            $table->boolean('processed')->default(false);
            $table->string('payment_ref')->nullable();
            $table->timestamps();
        });

        Schema::create('wechat_order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('wechat_orders')->cascadeOnDelete();
            $table->foreignId('menu_id')->constrained('wechat_menus');
            $table->string('name');
            $table->unsignedInteger('qty');
            $table->decimal('price', 10, 2);
            $table->json('options')->nullable();
            $table->decimal('subtotal', 10, 2);
            $table->timestamps();
        });

        Schema::create('wechat_loyalty_wallets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('wechat_customer_id')->unique()->constrained('wechat_customers')->cascadeOnDelete();
            $table->unsignedInteger('balance')->default(0);
            $table->unsignedInteger('frozen')->default(0);
            $table->timestamps();
        });

        Schema::create('wechat_loyalty_ledgers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('wechat_customer_id')->constrained('wechat_customers')->cascadeOnDelete();
            $table->foreignId('order_id')->nullable()->constrained('wechat_orders')->nullOnDelete();
            $table->integer('delta');
            $table->string('reason');
            $table->unsignedInteger('balance_after');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wechat_loyalty_ledgers');
        Schema::dropIfExists('wechat_loyalty_wallets');
        Schema::dropIfExists('wechat_order_items');
        Schema::dropIfExists('wechat_orders');
        Schema::dropIfExists('wechat_addresses');
        Schema::dropIfExists('wechat_dinein_sessions');
        Schema::dropIfExists('wechat_customers');
        Schema::dropIfExists('wechat_menu_options');
        Schema::dropIfExists('wechat_menus');
        Schema::dropIfExists('wechat_categories');
        Schema::dropIfExists('wechat_dining_tables');
        Schema::dropIfExists('wechat_locations');
    }
};
