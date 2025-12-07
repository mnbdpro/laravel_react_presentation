import { Head } from '@inertiajs/react';

interface Quiz {
    id: number;
    title: string;
    // Add other fields as needed
}

interface Props {
    quizzes: Quiz[];
}

export default function Index({ quizzes }: Props) {
    return (
        <>
            <Head title="Instructor Quiz Index" />
            <div>Instructor Quiz Index Page - {quizzes.length} quizzes</div>
        </>
    );
}
