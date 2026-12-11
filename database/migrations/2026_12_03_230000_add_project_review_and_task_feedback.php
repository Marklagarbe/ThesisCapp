<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->string('approval_status', 30)->default('approved');
        });

        Schema::create('project_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('kind', 30);
            $table->text('body')->nullable();
            $table->timestamps();
        });

        Schema::create('task_feedback', function (Blueprint $table) {
            $table->id();
            $table->foreignId('task_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('kind', 20);
            $table->unsignedTinyInteger('score')->nullable();
            $table->text('body')->nullable();
            $table->timestamps();
        });

        foreach ([
            ['instructor', 'projects.review'],
            ['instructor', 'tasks.manage'],
            ['instructor', 'tasks.score'],
            ['adviser', 'projects.review'],
            ['adviser', 'projects.approve'],
            ['adviser', 'tasks.comment'],
        ] as [$role, $permission]) {
            DB::table('role_permissions')->insertOrIgnore([
                'role' => $role,
                'permission' => $permission,
            ]);
        }
    }

    public function down(): void
    {
        DB::table('role_permissions')->whereIn('permission', [
            'projects.review', 'projects.approve', 'tasks.score', 'tasks.comment',
        ])->delete();

        Schema::dropIfExists('task_feedback');
        Schema::dropIfExists('project_reviews');

        Schema::table('projects', function (Blueprint $table) {
            $table->dropColumn('approval_status');
        });
    }
};
