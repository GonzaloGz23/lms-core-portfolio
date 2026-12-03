<?php

namespace Database\Seeders;

use App\Enums\CourseLevel;
use App\Enums\VideoStatus;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\Module;
use App\Models\User;
use Illuminate\Database\Seeder;

class DemoCatalogSeeder extends Seeder
{
    public function run(): void
    {
        // el teacher demo lo crea UserSeeder, que corre antes en DatabaseSeeder.
        $teacher = User::where('email', 'teacher@example.com')->firstOrFail();

        /** @var list<array{asset_id: string, playback_id: string, duration: float}> $assets */
        $assets = require database_path('seeders/data/mux-assets.php');

        /** @var list<array{
         *     slug: string,
         *     title: string,
         *     description: string,
         *     syllabus: string,
         *     level: string,
         *     base_price: float,
         *     offer_price: float|null,
         *     duration_months: int,
         *     extension_price_month: float|null,
         *     is_published: bool,
         *     modules: list<array{
         *         title: string,
         *         description: string,
         *         lessons: list<array{title: string, content: string, video?: bool, free?: bool}>
         *     }>
         * }> $catalog */
        $catalog = require database_path('seeders/data/demo-catalog.php');

        $assetCursor = 0;

        foreach ($catalog as $courseData) {
            // updateOrCreate: busca por slug; si existe lo actualiza, si no lo crea.
            // primer array = cómo buscar, segundo = qué escribir. IDEMPOTENTE.
            $course = Course::updateOrCreate(
                ['slug' => $courseData['slug']],
                [
                    'title'                 => $courseData['title'],
                    'description'           => $courseData['description'],
                    'syllabus'              => $courseData['syllabus'],
                    'level'                 => CourseLevel::from($courseData['level']),
                    'base_price'            => $courseData['base_price'],
                    'offer_price'           => $courseData['offer_price'],
                    'duration_months'       => $courseData['duration_months'],
                    'extension_price_month' => $courseData['extension_price_month'],
                    'is_published'          => $courseData['is_published'],
                    'created_by'            => $teacher->id,
                ]
            );

            foreach ($courseData['modules'] as $modulePosition => $moduleData) {
                $module = Module::updateOrCreate(
                    ['course_id' => $course->id, 'title' => $moduleData['title']],
                    [
                        'description' => $moduleData['description'],
                        'order'       => $modulePosition + 1,
                    ]
                );

                foreach ($moduleData['lessons'] as $lessonPosition => $lessonData) {
                    // Sin la clave 'video', la lección lleva video. Con false, es solo texto.
                    $hasVideo = $lessonData['video'] ?? true;

                    $video = [
                        'video_url'          => null,
                        'video_duration_sec' => null,
                        'external_video_id'  => null,
                        'playback_id'        => null,
                        'video_status'       => null,
                    ];

                    if ($hasVideo && $assets !== []) {
                        // reparto circular: cuando se acaban los 9, vuelve al primero.
                        $asset       = $assets[$assetCursor] ?? $assets[0];
                        $assetCursor = ($assetCursor + 1) % count($assets);

                        $video = [
                            'video_url'          => null,
                            'video_duration_sec' => (int) round($asset['duration']),
                            'external_video_id'  => $asset['asset_id'],
                            'playback_id'        => $asset['playback_id'],
                            'video_status'       => VideoStatus::Ready,
                        ];
                    }

                    Lesson::updateOrCreate(
                        ['module_id' => $module->id, 'title' => $lessonData['title']],
                        [
                            'content'         => $lessonData['content'],
                            'order'           => $lessonPosition + 1,
                            'is_free_preview' => $lessonData['free'] ?? false,
                            ...$video,
                        ]
                    );
                }
            }
        }
    }
}
