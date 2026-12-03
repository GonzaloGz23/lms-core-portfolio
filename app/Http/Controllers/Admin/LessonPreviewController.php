<?php

namespace App\Http\Controllers\Admin;

use App\Enums\VideoStatus;
use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Lesson;
use App\Support\Mux\PlaybackToken;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class LessonPreviewController extends Controller
{
    public function show(Request $request, Course $course, Lesson $lesson): Response
    {
        // la lección ya viene atada DENTRO del curso por scopeBindings()
        $this->authorize('manageContent', $course);

        $playbackToken = null;

        // sin playback_id o sin "ready" no hay nada que firmar
        if ($lesson->playback_id !== null && $lesson->video_status === VideoStatus::Ready) {
            $playbackToken = PlaybackToken::for($lesson->playback_id);
        }

        return Inertia::render('admin/lessons/preview', [
            'course'         => [
                'id'    => $course->id,
                'title' => $course->title,
            ],
            'lesson'         => [
                'id'                 => $lesson->id,
                'title'              => $lesson->title,
                'content'            => $lesson->content,
                'video_status'       => $lesson->video_status?->value,
                'playback_id'        => $lesson->playback_id,
                'video_duration_sec' => $lesson->video_duration_sec,
            ],
            'playbackToken'  => $playbackToken,
            'watermarkEmail' => $request->user()?->email,
        ]);
    }
}
