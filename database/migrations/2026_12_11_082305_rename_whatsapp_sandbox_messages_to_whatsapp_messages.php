<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('whatsapp_sandbox_messages') && ! Schema::hasTable('whatsapp_messages')) {
            Schema::rename('whatsapp_sandbox_messages', 'whatsapp_messages');
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('whatsapp_messages') && ! Schema::hasTable('whatsapp_sandbox_messages')) {
            Schema::rename('whatsapp_messages', 'whatsapp_sandbox_messages');
        }
    }
};
