import { Head } from '@inertiajs/react';

interface QuizAttempt {
    id: number;
    // Add other fields as needed
}

interface Props {
    attempt: QuizAttempt;
    results: any;
}

export default function Results({ attempt, results }: Props) {
    return (
        <>
            <Head title="Quiz Results" />
            <div>Quiz Results Page - Attempt ID: {attempt.id}</div>
        </>
    );
}
