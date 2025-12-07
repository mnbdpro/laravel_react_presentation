import { Head } from '@inertiajs/react';

interface QuizAttempt {
    id: number;
    // Add other fields as needed
}

interface Question {
    id: number;
    // Add other fields as needed
}

interface Props {
    attempt: QuizAttempt;
    questions: Question[];
}

export default function Attempt({ attempt, questions }: Props) {
    return (
        <>
            <Head title="Quiz Attempt" />
            <div>Quiz Attempt Page - Attempt ID: {attempt.id}</div>
        </>
    );
}
