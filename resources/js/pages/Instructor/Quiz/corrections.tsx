import { Head } from '@inertiajs/react';

interface QuizAttempt {
    id: number;
    // Add other fields as needed
}

interface Props {
    attempts: QuizAttempt[];
}

export default function Corrections({ attempts }: Props) {
    return (
        <>
            <Head title="Quiz Corrections" />
            <div>Quiz Corrections Page - {attempts.length} attempts</div>
        </>
    );
}
