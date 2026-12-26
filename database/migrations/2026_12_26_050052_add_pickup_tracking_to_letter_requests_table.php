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
        Schema::table('letter_requests', function (Blueprint $table) {
            $table->timestamp('picked_up_at')->nullable()->after('pickup_note');
            $table->string('picked_up_by_name')->nullable()->after('picked_up_at');
            $table->foreignId('picked_up_officer_id')->nullable()->after('picked_up_by_name')->constrained('users')->nullOnDelete();
            $table->string('picked_up_officer_name')->nullable()->after('picked_up_officer_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('letter_requests', function (Blueprint $table) {
            $table->dropConstrainedForeignId('picked_up_officer_id');
            $table->dropColumn([
                'picked_up_at',
                'picked_up_by_name',
                'picked_up_officer_name',
            ]);
        });
    }
};
