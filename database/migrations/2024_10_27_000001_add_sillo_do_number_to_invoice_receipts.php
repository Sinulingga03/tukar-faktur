<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up()
    {
        Schema::table('invoice_receipts', function (Blueprint $table) {
            $table->string('sillo_do_number')->nullable()->after('do_number');
        });
    }
    public function down()
    {
        Schema::table('invoice_receipts', function (Blueprint $table) {
            $table->dropColumn('sillo_do_number');
        });
    }
};
?>