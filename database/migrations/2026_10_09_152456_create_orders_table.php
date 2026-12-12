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
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_number', 50)->unique();

            // RELACIONES
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('business_id')->nullable()->constrained('businesses')->nullOnDelete();
            $table->foreignId('delivery_user_id')->nullable()->constrained('users')->nullOnDelete();

            // DATOS DE ENTREGA
            $table->string('customer_name', 150);
            $table->string('customer_phone', 30);
            $table->string('customer_address');
            $table->text('notes')->nullable();

            $table->enum('delivery_mode', ['delivery', 'pickup'])->default('delivery');
            $table->decimal('distance_km', 5, 1)->default(0);

            // PAGO
            $table->string('payment_method', 50)->default('efectivo');
            $table->enum('payment_status', ['pending', 'paid'])->default('pending');
            $table->string('voucher_url')->nullable();

            // FACTURA ELECTRÓNICA
            $table->string('invoice_number', 30)->nullable();
            $table->string('cufe', 120)->nullable();
            $table->decimal('subtotal', 12, 2)->default(0);
            $table->decimal('delivery_fee', 12, 2)->default(4000);
            $table->decimal('total_amount', 12, 2)->default(0);

            $table->enum('status', ['pending', 'accepted', 'in_transit', 'delivered', 'cancelled'])->default('pending');
            $table->timestamps();
        });

        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained('products')->nullOnDelete();
            $table->string('product_name', 150);
            $table->decimal('price', 12, 2);
            $table->integer('quantity')->default(1);
            $table->decimal('subtotal', 12, 2);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
    }
};
