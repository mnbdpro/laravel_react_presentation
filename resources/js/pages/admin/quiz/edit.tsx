import { Head } from '@inertiajs/react';

interface Quiz {
    id: number;
    title: string;
    // Add other fields as needed
}

interface Formation {
    id: number;
    title: string;
    // Add other fields as needed
}

interface Props {
    quiz: Quiz;
    formations: Formation[];
}

export default function Edit({ quiz, formations }: Props) {
    return (
        <>
            <Head title={`Edit Quiz: ${quiz.title}`} />
            <div>Edit Quiz Page - Quiz ID: {quiz.id}</div>
        </>
    );
}
