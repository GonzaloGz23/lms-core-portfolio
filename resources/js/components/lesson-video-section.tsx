// Externos (React primero, luego otras librerías)
import { usePoll } from '@inertiajs/react';
import { useEffect, useRef, useState } from 'react';

// Internos (Componentes UI y componentes propios)
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import VideoUploader from '@/components/video-uploader';

// Rutas
import lessonRoutes from '@/routes/admin/lessons';

// Tipos
import type { CourseLesson } from '@/types';

// contrato
interface Props {
    lesson: CourseLesson;
    courseId: number;
}

// constantes - no cambian con el tiempo por lo que están afuera del componente
const POLL_INTERVAL_MS = 3000;
const POLL_TIMEOUT_MS = 60_000;

export default function LessonVideoSection({ lesson, courseId }: Props) {
    // cada vez que se re-renderiza de nuevo, status toma el valor de lesson.video_status.
    const status = lesson.video_status;

    // banderas
    const [pendingUpload, setPendingUpload] = useState<{
        baselineAssetId: string | null;
    } | null>(null);
    const [timedOut, setTimedOut] = useState(false);

    const { start, stop } = usePoll(
        POLL_INTERVAL_MS,
        { only: ['course'], showProgress: false },
        { autoStart: false },
    );

    const startRef = useRef(start);
    const stopRef = useRef(stop);

    useEffect(() => {
        startRef.current = start;
        stopRef.current = stop;
    });

    const assetChanged =
        lesson.external_video_id !== pendingUpload?.baselineAssetId;

    const awaitingNewAsset = pendingUpload !== null && !assetChanged;

    const shouldPoll =
        !timedOut && (awaitingNewAsset || status === 'processing');

    useEffect(() => {
        if (shouldPoll) {
            startRef.current();
        } else {
            stopRef.current();
        }
    }, [shouldPoll]);

    useEffect(() => {
        if (!shouldPoll) return;

        const timer = window.setTimeout(
            () => setTimedOut(true),
            POLL_TIMEOUT_MS,
        );

        return () => window.clearTimeout(timer);
    }, [shouldPoll]);

    const handleUploaded = () => {
        setPendingUpload({ baselineAssetId: lesson.external_video_id });
        setTimedOut(false);
    };

    const waiting = !timedOut && (awaitingNewAsset || status === 'processing');
    let waitingLabel = 'Procesando video...';

    if (awaitingNewAsset) {
        waitingLabel = pendingUpload?.baselineAssetId
            ? 'Reemplazando el video...'
            : 'Recibiendo el video...';
    }

    return (
        <div className="space-y-2 border-t pt-4">
            <Label>Video</Label>

            {status === null && !waiting && (
                <VideoUploader
                    lessonId={lesson.id}
                    onUploaded={handleUploaded}
                />
            )}

            {waiting && (
                <p className="flex items-center gap-2 text-sm text-muted-foreground">
                    <Spinner /> {waitingLabel}
                </p>
            )}

            {status === 'ready' && !waiting && (
                <div className="space-y-2">
                    <div className="flex flex-wrap items-center justify-between gap-2">
                        <p className="text-sm">Video cargado.</p>
                        <Button asChild variant="outline" size="sm">
                            <a
                                href={lessonRoutes.preview.url({
                                    course: courseId,
                                    lesson: lesson.id,
                                })}
                                target="_blank"
                                rel="noreferrer"
                            >
                                Ver video
                            </a>
                        </Button>
                    </div>
                    <VideoUploader
                        lessonId={lesson.id}
                        onUploaded={handleUploaded}
                    />
                </div>
            )}

            {status === 'failed' && !waiting && (
                <div className="space-y-2">
                    <p className="text-sm text-red-500">
                        No se pudo procesar el video.
                    </p>
                    <VideoUploader
                        lessonId={lesson.id}
                        onUploaded={handleUploaded}
                    />
                </div>
            )}

            {timedOut && (
                <p className="text-xs text-muted-foreground">
                    {status === 'processing'
                        ? 'Sigue procesando. Cerrá y volvé a abrir en un rato.'
                        : 'Mux no confirmó la subida. Probá de nuevo en un rato.'}
                </p>
            )}
        </div>
    );
}
