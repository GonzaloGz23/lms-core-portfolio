<?php

/* planos de tu base de tus tablas que pueden actuar como el "git" de las BD */
/* NUNCA modifiques migraciones que ya corrieron. Si necesitas cambiar algo, crear una migración nueva */
use App\Enums\UserRole; // "use" importa el enum
use Illuminate\Database\Migrations\Migration; // clase base para las migraciones
use Illuminate\Database\Schema\Blueprint; // "lapiz" para dibujar la estructura de la tabla
use Illuminate\Support\Facades\Schema; // "arquitecto" que lee el Blueprint. Le dice a la BD "crea esto", "borra esto"

return new class extends Migration // debe tener up() y down()
{
    public function up(): void // se ejecuta al correr la migración "ddev php artisan migrate". Crea columnas,tablas índices.
    {
        Schema::table('users', function (Blueprint $table) { // "quiero MODIFICAR la tabla"
            $table->string('google_id')->nullable()->unique()->after('id'); // after('colum') coloca la columna después de colum
            $table->text('avatar')->nullable()->after('email');
            $table->string('role', 20)->default(UserRole::Student->value)->after('avatar');
        });
    }

    public function down(): void // Es el "deshacer" desde la última migración. "ddev php artisan migrate:rollback", es como ctrl + z de la BD
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['google_id', 'avatar', 'role']);
        });
    }
};
