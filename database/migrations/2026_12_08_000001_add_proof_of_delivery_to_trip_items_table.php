<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $hasPhoto = Schema::hasColumn('trip_items', 'pod_photo_path');
        $hasSignature = Schema::hasColumn('trip_items', 'pod_signature_path');
        $hasRecipient = Schema::hasColumn('trip_items', 'pod_recipient_name');
        $hasCapturedAt = Schema::hasColumn('trip_items', 'pod_captured_at');

        Schema::table('trip_items', function (Blueprint $table) use ($hasPhoto, $hasSignature, $hasRecipient, $hasCapturedAt) {
            if (! $hasPhoto) {
                $table->string('pod_photo_path', 255)->nullable();
            }
            if (! $hasSignature) {
                $table->string('pod_signature_path', 255)->nullable();
            }
            if (! $hasRecipient) {
                $table->string('pod_recipient_name', 100)->nullable();
            }
            if (! $hasCapturedAt) {
                $table->timestamp('pod_captured_at')->nullable();
            }
        });
    }

    public function down(): void
    {
        foreach (['pod_photo_path', 'pod_signature_path', 'pod_recipient_name', 'pod_captured_at'] as $column) {
            if (Schema::hasColumn('trip_items', $column)) {
                Schema::table('trip_items', fn (Blueprint $table) => $table->dropColumn($column));
            }
        }
    }
};
