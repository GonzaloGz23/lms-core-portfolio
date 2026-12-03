export type CourseLevel = 'beginner' | 'intermediate' | 'advanced';
export type VideoStatus = 'processing' | 'ready' | 'failed';

export type CourseCreator = {
    id: number;
    email: string;
    profile: {
        first_name: string;
        last_name: string;
    };
};

export type CourseLesson = {
    id: number;
    module_id: number;
    title: string;
    content: string | null;
    video_duration_sec: number | null;
    video_url: string | null;
    external_video_id: string | null; // ASSET ID DE MUX
    playback_id: string | null; // PLAYBACK ID DE MUX
    video_status: VideoStatus | null; // null = sin video
    is_free_preview: boolean;
    order: number;
};

export type CourseModule = {
    id: number;
    course_id: number;
    title: string;
    description: string | null;
    order: number;
    lessons: CourseLesson[];
};

export type CourseContent = {
    id: number;
    title: string;
    modules: CourseModule[];
};
