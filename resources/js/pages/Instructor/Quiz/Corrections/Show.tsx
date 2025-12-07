import { Head } from '@inertiajs/react';

interface UserAnswer {
    id: number;
    // Add other fields as needed
}

interface Props {
    userAnswer: UserAnswer;
}

export default function Show({ userAnswer }: Props) {
    return (
        <>
            <Head title="Quiz Correction" />
            <div>Quiz Correction Show - Answer ID: {userAnswer.id}</div>
        </>
    );
}
