<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shops', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('type', 50)->default('restaurant');
            $table->string('phone', 50)->nullable();
            $table->text('address')->nullable();
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('shop_id')->nullable()->after('id')->constrained('shops')->nullOnDelete();
        });

        Schema::table('suppliers', function (Blueprint $table) {
            $table->foreignId('shop_id')->nullable()->after('id')->constrained('shops')->cascadeOnDelete();
            $table->index(['shop_id', 'name']);
        });

        Schema::table('ingredients', function (Blueprint $table) {
            $table->foreignId('shop_id')->nullable()->after('id')->constrained('shops')->cascadeOnDelete();
            $table->dropUnique(['sku']);
            $table->unique(['shop_id', 'sku']);
            $table->index(['shop_id', 'active', 'name']);
        });

        Schema::table('stock_movements', function (Blueprint $table) {
            $table->foreignId('shop_id')->nullable()->after('id')->constrained('shops')->cascadeOnDelete();
            $table->index(['shop_id', 'created_at']);
        });

        Schema::table('purchase_receipts', function (Blueprint $table) {
            $table->foreignId('shop_id')->nullable()->after('id')->constrained('shops')->cascadeOnDelete();
            $table->index(['shop_id', 'purchased_at']);
        });

        // Rattacher automatiquement toutes les données existantes à la boutique principale
        $hasExistingData = DB::table('users')->exists()
            || DB::table('suppliers')->exists()
            || DB::table('ingredients')->exists()
            || DB::table('stock_movements')->exists()
            || DB::table('purchase_receipts')->exists();

        if ($hasExistingData) {
            $now = now();
            $defaultShopId = DB::table('shops')->insertGetId([
                'name' => 'Boutique Principale',
                'type' => 'restaurant',
                'active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            DB::table('users')
                ->whereNull('shop_id')
                ->where('role', '!=', 'super_admin')
                ->update(['shop_id' => $defaultShopId]);

            DB::table('suppliers')->whereNull('shop_id')->update(['shop_id' => $defaultShopId]);
            DB::table('ingredients')->whereNull('shop_id')->update(['shop_id' => $defaultShopId]);
            DB::table('stock_movements')->whereNull('shop_id')->update(['shop_id' => $defaultShopId]);
            DB::table('purchase_receipts')->whereNull('shop_id')->update(['shop_id' => $defaultShopId]);
        }
    }

    public function down(): void
    {
        Schema::table('purchase_receipts', function (Blueprint $table) {
            $table->dropIndex(['shop_id', 'purchased_at']);
            $table->dropConstrainedForeignId('shop_id');
        });

        Schema::table('stock_movements', function (Blueprint $table) {
            $table->dropIndex(['shop_id', 'created_at']);
            $table->dropConstrainedForeignId('shop_id');
        });

        Schema::table('ingredients', function (Blueprint $table) {
            $table->dropIndex(['shop_id', 'active', 'name']);
            $table->dropUnique(['shop_id', 'sku']);
            $table->unique('sku');
            $table->dropConstrainedForeignId('shop_id');
        });

        Schema::table('suppliers', function (Blueprint $table) {
            $table->dropIndex(['shop_id', 'name']);
            $table->dropConstrainedForeignId('shop_id');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('shop_id');
        });

        Schema::dropIfExists('shops');
    }
};
