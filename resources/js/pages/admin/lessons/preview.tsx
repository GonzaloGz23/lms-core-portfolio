/* externo */
import { Head, Link } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
/* interno */
import LessonPlayer from '@/components/lesson-player';
import { Button } from '@/components/ui/button';
import courseRoutes from '@/routes/admin/courses';
/* tipos */
import type { VideoStatus } from '@/types';

interface Props {
    course: { id: number; title: string };
    lesson: {
        id: number;
        title: string;
        content: string | null;
        video_status: VideoStatus | null;
        playback_id: string | null;
        video_duration_sec: number | null;
    };
    playbackToken: string | null;
    watermarkEmail: string | null;
}

// 'pad' = rellenar, "start" = al inicio: "1:05" en vez de "1:5"
function formatDuration(seconds: number | null): string | null {
    if (seconds === null) {
        return null;
    }

    const minutes = Math.floor(seconds / 60);
    const rest = seconds % 60;

    return `${minutes}:${rest.toString().padStart(2, '0')}`;
}

function statusMessage(status: VideoStatus | null): string {
    if (status === 'processing')
        return 'El video se está procesando. Recargá la página en un rato.';

    if (status === 'failed') return 'No se pudo procesar el video.';

    return 'Esta lección todavía no tiene video.';
}

export default function Preview({
    course,
    lesson,
    playbackToken,
    watermarkEmail,
}: Props) {
    const duration = formatDuration(lesson.video_duration_sec);

    return (
        <>
            <Head title={`${lesson.title} — Vista previa`} />

            <div className="mx-auto max-w-5xl px-4 py-8 sm:px-6 lg:px-8">
                <div className="mb-6 flex flex-wrap items-center justify-between gap-4">
                    <div>
                        <p className="text-sm text-muted-foreground">
                            {course.title}
                        </p>
                        <h1 className="text-2xl font-bold tracking-tight">
                            {lesson.title}
                        </h1>
                        {duration && (
                            <p className="mt-1 text-sm text-muted-foreground">
                                Duración: {duration}
                            </p>
                        )}
                    </div>

                    <Button asChild variant="outline">
                        <Link href={courseRoutes.content(course.id)}>
                            <ArrowLeft className="mr-2 h-4 w-4" />
                            Volver al builder
                        </Link>
                    </Button>
                </div>

                {playbackToken !== null && lesson.playback_id !== null ? (
                    <LessonPlayer
                        playbackId={lesson.playback_id}
                        playbackToken={playbackToken}
                        watermarkEmail={watermarkEmail ?? undefined}
                    />
                ) : (
                    <div className="rounded-lg border border-dashed p-10 text-center text-sm text-muted-foreground">
                        {statusMessage(lesson.video_status)}
                    </div>
                )}
            </div>
        </>
    );
}
