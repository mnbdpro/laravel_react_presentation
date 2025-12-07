import { Head } from '@inertiajs/react';

interface Quiz {
    id: number;
    title: string;
    description: string;
    // Add other fields as needed
}

interface Props {
    quiz: Quiz;
    canAttempt: boolean;
}

export default function Show({ quiz, canAttempt }: Props) {
    return (
        <>
            <Head title={quiz.title} />
            <div>Quiz Show Page - {quiz.title}</div>
        </>
    );
}
