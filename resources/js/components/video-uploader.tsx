import { useState } from 'react';
import type { ChangeEvent } from 'react';
import { toast } from 'sonner';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Progress } from '@/components/ui/progress';
import { postJson } from '@/lib/http';

interface Props {
    lessonId: number;
    onUploaded: () => void;
}

/**
 * Sube el archivo a Mux con XHR
 * fetch no expone el progreso de subida; xhr.upload sí.
 */
function putToMux(
    url: string,
    file: File,
    onProgress: (p: number) => void,
): Promise<void> {
    return new Promise((resolve, reject) => {
        const xhr = new XMLHttpRequest();
        // la URL ya está firmada por Mux: el archivo va crudo, sin multipart
        xhr.open('PUT', url);
        xhr.setRequestHeader(
            'Content-Type',
            file.type || 'application/octet-stream',
        );

        xhr.upload.onprogress = (event) => {
            if (!event.lengthComputable) return;

            onProgress(Math.round((event.loaded / event.total) * 100));
        };

        xhr.onload = () => {
            // onload también dispara con 4xx/5xx: hay que mirar el status
            if (xhr.status >= 200 && xhr.status < 300) {
                resolve();
            } else {
                reject(new Error(`Mux respondió ${xhr.status}`));
            }
        };

        xhr.onerror = () => reject(new Error('Error de red subiendo a Mux'));

        xhr.send(file);
    });
}

export default function VideoUploader({ lessonId, onUploaded }: Props) {
    const [uploading, setUploading] = useState(false);
    const [progress, setProgress] = useState(0);
    const [selected, setSelected] = useState<File | null>(null);

    const handleFileChange = (e: ChangeEvent<HTMLInputElement>) => {
        const file = e.target.files?.[0];

        // sin esto, elegir el MISMO archivo dos veces no dispara onChange
        e.target.value = '';

        if (!file) return;

        if (!file.type.startsWith('video/')) {
            toast.error('El archivo tiene que ser un video');

            return;
        }

        // todavía no se sube: queda esperando la confirmación
        setSelected(file);
    };
    const startUpload = async (file: File) => {
        setUploading(true);
        setProgress(0);

        try {
            const { upload_url } = await postJson<{ upload_url: string }>(
                `/admin/lessons/${lessonId}/upload-url`,
            );

            await putToMux(upload_url, file, setProgress);
            setSelected(null); // éxito: la confirmación ya no corresponde
            onUploaded(); // avisa al componente padre
        } catch (error) {
            // postJson lanza con el mensaje del servidor
            toast.error(
                error instanceof Error
                    ? error.message
                    : 'No se pudo subir el video',
            );

            console.error(error);
        } finally {
            setUploading(false);
        }
    };

    return (
        <div className="space-y-2">
            <Input
                type="file"
                accept="video/*"
                onChange={handleFileChange}
                disabled={uploading || selected !== null}
            />

            {selected && !uploading && (
                <div className="space-y-2 rounded-md border p-3">
                    <p className="truncate text-sm font-medium">
                        {selected.name}
                    </p>
                    <p className="text-xs text-muted-foreground">
                        {(selected.size / 1024 / 1024).toFixed(1)} MB
                    </p>
                    <p className="text-sm">¿Subir este video a Mux?</p>
                    <div className="flex gap-2">
                        <Button
                            type="button"
                            size="sm"
                            onClick={() => startUpload(selected)}
                        >
                            Subir
                        </Button>
                        <Button
                            type="button"
                            size="sm"
                            variant="outline"
                            onClick={() => setSelected(null)}
                        >
                            Cancelar
                        </Button>
                    </div>
                </div>
            )}

            {uploading && (
                <div className="space-y-1">
                    <Progress value={progress} />
                    <p className="text-xs text-muted-foreground">
                        Subiendo video... {progress}%
                    </p>
                </div>
            )}
        </div>
    );
}
