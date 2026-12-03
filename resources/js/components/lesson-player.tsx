// /* externo */
import MuxPlayer from '@mux/mux-player-react';
/* tipos */
interface Props {
    playbackId: string;
    playbackToken: string;
    watermarkEmail?: string;
}

export default function LessonPlayer({
    playbackId,
    playbackToken,
    watermarkEmail,
}: Props) {
    return (
        <div className="relative overflow-hidden rounded-lg border bg-black">
            <MuxPlayer
                playbackId={playbackId}
                tokens={{ playback: playbackToken }}
                streamType="on-demand"
                className="aspect-video w-full"
            />
            {watermarkEmail && (
                <div className="pointer-events-none absolute inset-0 flex items-center justify-center">
                    <span className="rotate-[-30deg] text-2xl font-bold text-white/20 select-none">
                        {watermarkEmail}
                    </span>
                </div>
            )}
        </div>
    );
}
