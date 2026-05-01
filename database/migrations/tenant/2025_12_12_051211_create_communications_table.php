<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('communications', function (Blueprint $table) {
            $table->id();

            // Message content
            $table->string('subject');
            $table->text('body');
            $table->string('category')->nullable(); // hazard, maintenance, announcement

            // Recipient info
            $table->string('recipient_type'); // all_residents, all_staff, everyone, custom
            $table->integer('recipient_count')->default(0);
            $table->json('custom_recipients')->nullable(); // For custom selection

            // Sender info
            $table->foreignId('sent_by')->constrained('users');
            $table->timestamp('sent_at')->nullable();

            // Status tracking
            $table->enum('status', ['draft', 'sending', 'sent', 'failed'])->default('draft');
            $table->integer('sent_count')->default(0);
            $table->integer('failed_count')->default(0);

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('communications');
    }
};
